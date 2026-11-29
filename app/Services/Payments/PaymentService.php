<?php

namespace App\Services\Payments;

use App\Events\Payments\PaymentCaptured;
use App\Exceptions\BusinessRuleException;
use App\Exceptions\ProviderUnavailableException;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\PaymentWebhookEvent;
use App\Models\Refund;
use App\Models\User;
use App\Services\Booking\BookingService;
use App\Services\Finance\PartnerLedgerService;
use App\Services\Finance\RefundService;
use App\Services\Support\NotificationService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

/**
 * Payment orchestration.
 *
 * A payment row is an append-only record of what a provider (or an operator
 * acting on a manual bank transfer) actually did. Nothing is ever marked
 * captured without a provider reference or a manual bank reference.
 */
class PaymentService
{
    public function __construct(
        private readonly PaymentGatewayManager $gateways,
        private readonly BookingService $bookings,
        private readonly RefundService $refunds,
        private readonly PartnerLedgerService $ledger,
        private readonly NotificationService $notifications) {}

    /**
     * Create the payment attempt for a pending booking.
     *
     * @param  array<string, mixed>  $options
     * @return array{payment: Payment, gateway: array<string, mixed>}
     */
    public function createForBooking(Booking $booking, User $user, ?PaymentMethod $method = null, array $options = []): array
    {
        $gateway = $this->gateways->gateway();

        $payment = DB::transaction(function () use ($booking, $user, $method, $options, $gateway) {
            $locked = Booking::query()->lockForUpdate()->findOrFail($booking->getKey());

            if ((int) $locked->user_id !== (int) $user->getKey()) {
                abort(404);
            }

            if ($locked->status !== Booking::STATUS_PENDING_PAYMENT) {
                throw new BusinessRuleException('This booking is not awaiting payment.');
            }

            if ($locked->expires_at !== null && $locked->expires_at->isPast()) {
                throw new BusinessRuleException('This booking has expired.');
            }

            $existing = Payment::query()
                ->where('booking_id', $locked->getKey())
                ->whereIn('status', [Payment::STATUS_PENDING, Payment::STATUS_AUTHORIZED])
                ->latest('id')
                ->first();

            if ($existing !== null) {
                return $existing;
            }

            if (! empty($options['idempotency_key'])) {
                $byKey = Payment::query()
                    ->where('idempotency_key', $options['idempotency_key'])
                    ->first();

                if ($byKey !== null) {
                    if ((int) $byKey->booking_id !== (int) $locked->getKey()) {
                        throw new BusinessRuleException('This idempotency key belongs to another payment.');
                    }

                    return $byKey;
                }
            }

            $payment = Payment::create([
                'reference' => $this->newReference(),
                'booking_id' => $locked->getKey(),
                'user_id' => $user->getKey(),
                'payment_method_id' => $method?->getKey(),
                'provider' => $gateway->driver(),
                'idempotency_key' => $options['idempotency_key'] ?? 'booking:'.$locked->getKey().':'.Str::uuid(),
                'amount_cents' => (int) $locked->total_cents,
                'currency' => $locked->currency,
                'status' => Payment::STATUS_PENDING,
                'card_brand' => $method?->brand,
                'card_last4' => $method?->last4,
            ]);

            $payment->booking->statusHistories()->create([
                'from_status' => null,
                'to_status' => Booking::STATUS_PENDING_PAYMENT,
                'actor_user_id' => $user->getKey(),
                'note' => 'Payment attempt '.$payment->reference,
            ]);

            return $payment;
        });

        if (! $gateway->isConfigured()) {
            return [
                'payment' => $payment,
                'gateway' => [
                    'driver' => $gateway->driver(),
                    'available' => false,
                    'message' => 'No payment provider is connected. The booking remains pending; an operator can record a manual bank transfer.',
                ],
            ];
        }

        try {
            $intent = $gateway->createIntent($payment, $options);

            $payment->forceFill([
                'provider_payment_id' => $intent['provider_reference'],
                'status' => $this->mapIntentStatus($intent['status'] ?? 'pending'),
                'authorized_at' => ($intent['status'] ?? null) === 'authorized' ? now() : null,
                'metadata' => array_merge($payment->metadata ?? [], $intent['metadata'] ?? []),
            ])->save();

            return [
                'payment' => $payment->refresh(),
                'gateway' => [
                    'driver' => $gateway->driver(),
                    'available' => true,
                    'client_secret' => $intent['client_secret'] ?? null,
                    'status' => $intent['status'] ?? 'pending',
                ],
            ];
        } catch (ProviderUnavailableException $e) {

            return [
                'payment' => $payment,
                'gateway' => [
                    'driver' => $gateway->driver(),
                    'available' => false,
                    'message' => $e->getMessage(),
                ],
            ];
        }
    }

    /**
     * An operator confirms a bank transfer or a provider capture out-of-band.
     * A reference or receipt is mandatory: this is the only evidence the money
     * arrived.
     */
    public function recordManualCapture(
        Payment $payment,
        User $actor,
        string $reference,
        ?string $receiptPath = null,
        ?int $providerFeeCents = null,
    ): Payment {
        return DB::transaction(function () use ($payment, $actor, $reference, $receiptPath, $providerFeeCents) {
            $locked = Payment::query()->lockForUpdate()->findOrFail($payment->getKey());

            if ($locked->status === Payment::STATUS_CAPTURED) {
                return $locked;
            }

            if (! in_array($locked->status, [Payment::STATUS_PENDING, Payment::STATUS_AUTHORIZED], true)) {
                throw new BusinessRuleException('This payment can no longer be captured.');
            }

            if (trim($reference) === '') {
                throw new BusinessRuleException('A bank or provider reference is required.');
            }

            if (Payment::query()
                ->where('provider', 'manual')
                ->where('provider_payment_id', $reference)
                ->whereKeyNot($locked->getKey())
                ->exists()) {
                throw new BusinessRuleException('This reference was already used for another payment.');
            }

            $locked->forceFill([
                'provider' => 'manual',
                'provider_payment_id' => $reference,
                'status' => Payment::STATUS_CAPTURED,
                'captured_at' => now(),
                'provider_fee_cents' => $providerFeeCents,
                'metadata' => array_merge($locked->metadata ?? [], [
                    'receipt_path' => $receiptPath,
                    'recorded_by' => $actor->getKey(),
                ]),
            ])->save();

            $this->bookings->confirm($locked->booking, $locked, $actor);

            // Only an explicitly confirmed fee is posted; null/zero means unknown.
            // Post it after the sale so the ledger keeps sale → commission → fee order.
            $this->ledger->recordGatewayFee((int) $locked->getKey(), $locked->booking, $providerFeeCents);

            DB::afterCommit(fn () => event(new PaymentCaptured($locked, $actor)));

            return $locked->refresh();
        });
    }

    /**
     * Provider webhook confirmed a capture. The provider may also report the
     * fee it charged; when absent nothing is posted to the ledger.
     */
    public function confirmCaptured(Payment $payment, ?string $providerReference = null, ?int $providerFeeCents = null): Payment
    {
        return DB::transaction(function () use ($payment, $providerReference, $providerFeeCents) {
            $locked = Payment::query()->lockForUpdate()->findOrFail($payment->getKey());

            if ($locked->status === Payment::STATUS_CAPTURED) {
                // A provider may report its fee in a later event. Post it once,
                // but never overwrite an already confirmed fee.
                if ($providerFeeCents !== null && $providerFeeCents > 0
                    && (int) $locked->provider_fee_cents <= 0) {
                    $locked->forceFill(['provider_fee_cents' => $providerFeeCents])->save();
                    $this->ledger->recordGatewayFee((int) $locked->getKey(), $locked->booking, $providerFeeCents);
                }

                return $locked->refresh();
            }

            if (! in_array($locked->status, [Payment::STATUS_PENDING, Payment::STATUS_AUTHORIZED], true)) {
                throw new BusinessRuleException('This payment cannot be captured.');
            }

            $fee = $providerFeeCents !== null && $providerFeeCents >= 0
                ? $providerFeeCents
                : null;

            $locked->forceFill([
                'status' => Payment::STATUS_CAPTURED,
                'captured_at' => now(),
                'provider_payment_id' => $providerReference ?? $locked->provider_payment_id,
                'provider_fee_cents' => $fee ?? $locked->provider_fee_cents,
            ])->save();

            $this->bookings->confirm($locked->booking, $locked, null);

            $this->ledger->recordGatewayFee((int) $locked->getKey(), $locked->booking, $fee);

            DB::afterCommit(fn () => event(new PaymentCaptured($locked, null)));

            return $locked->refresh();
        });
    }

    public function markFailed(Payment $payment, ?string $code = null): Payment
    {
        return DB::transaction(function () use ($payment, $code) {
            $locked = Payment::query()->lockForUpdate()->findOrFail($payment->getKey());

            if ($locked->status === Payment::STATUS_CAPTURED) {
                throw new BusinessRuleException('A captured payment cannot be marked as failed.');
            }

            if (in_array($locked->status, [Payment::STATUS_FAILED, Payment::STATUS_VOIDED], true)) {
                return $locked;
            }

            $locked->forceFill([
                'status' => Payment::STATUS_FAILED,
                'failed_at' => now(),
                'failure_code' => $code,
            ])->save();

            $this->notifications->send(
                $locked->user,
                'payment.failed',
                'Payment failed',
                'The payment for booking '.$locked->booking->reference.' could not be completed.',
                ['payment_id' => $locked->getKey()],
            );

            return $locked->refresh();
        });
    }

    /**
     * Idempotent webhook ingestion. The raw payload is verified before anything
     * is trusted; an unverifiable event is stored and ignored.
     *
     * @param  array<string, mixed>  $payload
     */
    public function handleWebhook(string $provider, string $rawPayload, array $payload, ?string $signature): PaymentWebhookEvent
    {
        $eventId = (string) ($payload['id'] ?? $payload['event_id'] ?? '');

        if ($eventId === '') {
            throw new BusinessRuleException('The webhook payload has no event id.');
        }

        $event = PaymentWebhookEvent::query()->firstOrCreate(
            ['provider' => $provider, 'event_id' => $eventId],
            [
                'type' => $payload['type'] ?? null,
                'payload' => $payload,
                'signature_valid' => false,
                'status' => 'received',
            ],
        );

        if (! $event->wasRecentlyCreated && in_array($event->status, ['processed', 'ignored'], true)) {
            return $event;
        }

        $valid = $this->gateways->gateway($provider)->verifyWebhook($rawPayload, $signature);

        $event->forceFill([
            'signature_valid' => $valid,
            'type' => $payload['type'] ?? $event->type,
            'payload' => $payload,
        ]);

        if (! $valid) {
            $event->forceFill([
                'status' => 'failed',
                'error' => 'Invalid or missing webhook signature.',
            ])->save();

            return $event;
        }

        try {
            $outcome = $this->dispatchEvent($provider, $payload);
            $event->forceFill([
                'status' => $outcome ? 'processed' : 'ignored',
                'processed_at' => now(),
                'error' => null,
            ])->save();
        } catch (Throwable $e) {
            $event->forceFill([
                'status' => 'failed',
                'error' => Str::limit($e->getMessage(), 500),
            ])->save();
        }

        return $event->refresh();
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function dispatchEvent(string $provider, array $payload): bool
    {
        $type = (string) ($payload['type'] ?? '');
        $data = (array) ($payload['data'] ?? $payload);

        return match (true) {
            in_array($type, ['payment.captured', 'payment_intent.succeeded'], true) => $this->captureFromPayload($provider, $data),
            in_array($type, ['payment.failed', 'payment_intent.payment_failed'], true) => $this->failFromPayload($provider, $data),
            in_array($type, ['refund.succeeded', 'refund.created'], true) => $this->refundSucceededFromPayload($provider, $data),
            in_array($type, ['refund.failed'], true) => $this->refundFailedFromPayload($provider, $data),
            default => false,
        };
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function captureFromPayload(string $provider, array $data): bool
    {
        $payment = $this->findPayment($provider, $data);

        if ($payment === null) {
            return false;
        }

        $fee = $data['provider_fee_cents'] ?? $data['fee_cents'] ?? $data['fee'] ?? null;

        $this->confirmCaptured(
            $payment,
            $data['id'] ?? $data['payment_id'] ?? null,
            is_numeric($fee) ? (int) $fee : null,
        );

        return true;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function failFromPayload(string $provider, array $data): bool
    {
        $payment = $this->findPayment($provider, $data);

        if ($payment === null) {
            return false;
        }

        $this->markFailed($payment, $data['failure_code'] ?? null);

        return true;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function refundSucceededFromPayload(string $provider, array $data): bool
    {
        $refund = $this->findRefund($provider, $data);

        if ($refund === null) {
            return false;
        }

        $this->refunds->markSucceededFromProvider($refund, (string) ($data['id'] ?? $data['refund_id'] ?? ''));

        return true;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function refundFailedFromPayload(string $provider, array $data): bool
    {
        $refund = $this->findRefund($provider, $data);

        if ($refund === null) {
            return false;
        }

        // A provider webhook has no authenticated user; record the failure with
        // a null actor instead of attributing it to an arbitrary account.
        $this->refunds->fail($refund, null, (string) ($data['failure_reason'] ?? 'Provider reported a failed refund.'));

        return true;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function findPayment(string $provider, array $data): ?Payment
    {
        $providerId = $data['id'] ?? $data['payment_id'] ?? null;
        $paymentId = $data['metadata']['payment_id'] ?? null;

        // Never resolve an unidentified webhook to an arbitrary payment.
        if ($providerId === null && $paymentId === null) {
            return null;
        }

        return Payment::query()
            ->when($providerId !== null, fn ($q) => $q->where('provider_payment_id', $providerId))
            ->when($providerId === null && $paymentId !== null, fn ($q) => $q->whereKey($paymentId))
            ->where('provider', $provider)
            ->first();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function findRefund(string $provider, array $data): ?Refund
    {
        $providerId = $data['id'] ?? $data['refund_id'] ?? null;
        $refundId = $data['metadata']['refund_id'] ?? null;

        // Never resolve an unidentified webhook to an arbitrary refund.
        if ($providerId === null && $refundId === null) {
            return null;
        }

        return Refund::query()
            ->when($providerId !== null, fn ($q) => $q->where('provider_refund_id', $providerId))
            ->when($providerId === null && $refundId !== null, fn ($q) => $q->whereKey($refundId))
            ->where('provider', $provider)
            ->first();
    }

    private function mapIntentStatus(string $status): string
    {
        return match ($status) {
            'authorized', 'requires_capture' => Payment::STATUS_AUTHORIZED,
            'captured', 'succeeded' => Payment::STATUS_CAPTURED,
            'failed', 'canceled' => Payment::STATUS_FAILED,
            default => Payment::STATUS_PENDING,
        };
    }

    private function newReference(): string
    {
        do {
            $reference = 'PAY-'.Str::upper(Str::random(10));
        } while (Payment::query()->where('reference', $reference)->exists());

        return $reference;
    }
}
