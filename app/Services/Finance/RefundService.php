<?php

namespace App\Services\Finance;

use App\Events\Refunds\RefundProcessed;
use App\Exceptions\BusinessRuleException;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\RoomType;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Refund lifecycle:
 *
 *   pending_approval -> approved -> processing -> succeeded
 *          |                |            |
 *          v                v            v
 *       rejected        cancelled      failed
 *
 * Money is never reported as returned until an authorised operator confirms it.
 * The ledger is written exactly once, in `complete()`, after the transfer is
 * evidenced (manual reference and/or receipt). Every transition is recorded in
 * the append-only status history.
 */
class RefundService
{
    public function __construct(
        private readonly PartnerLedgerService $ledger) {}

    /**
     * Register a refund request. It is NOT a refund yet: it waits for approval.
     */
    public function requestForBooking(
        Booking $booking,
        Payment $payment,
        int $amountCents,
        ?string $reason = null,
        string $type = Refund::TYPE_POLICY_AUTOMATIC,
        ?User $actor = null,
        ?string $idempotencyKey = null,
    ): Refund {
        return DB::transaction(function () use ($booking, $payment, $amountCents, $reason, $type, $actor, $idempotencyKey) {
            $booking = Booking::query()->lockForUpdate()->findOrFail($booking->getKey());
            $payment = Payment::query()->lockForUpdate()->findOrFail($payment->getKey());

            if ((int) $payment->booking_id !== (int) $booking->getKey()) {
                throw new BusinessRuleException('The payment does not belong to this booking.');
            }

            if ($payment->status !== Payment::STATUS_CAPTURED) {
                throw new BusinessRuleException('Only a captured payment can be refunded.');
            }

            if ($amountCents <= 0) {
                throw new BusinessRuleException('The refund amount must be positive.');
            }

            if ($payment->currency !== $booking->currency) {
                throw new BusinessRuleException('The payment currency does not match the booking.');
            }

            if ($type === Refund::TYPE_POLICY_AUTOMATIC && ! $this->isPolicyRefundEligible($booking)) {
                throw new BusinessRuleException('This booking is outside the automatic refund window.');
            }

            if ($idempotencyKey !== null) {
                $existing = Refund::query()->where('idempotency_key', $idempotencyKey)->first();

                if ($existing !== null) {
                    return $existing;
                }
            }

            $remaining = $this->remainingRefundable($payment);

            if ($amountCents > $remaining) {
                throw new BusinessRuleException(
                    'The refund amount exceeds the refundable balance of '.number_format($remaining / 100, 2).'.'
                );
            }

            $refund = Refund::create([
                'reference' => $this->newReference(),
                'booking_id' => $booking->getKey(),
                'payment_id' => $payment->getKey(),
                'type' => $type,
                'status' => Refund::STATUS_PENDING_APPROVAL,
                'amount_cents' => $amountCents,
                'reason' => $reason,
                'requested_by' => $actor?->getKey(),
                'requested_at' => now(),
                'idempotency_key' => $idempotencyKey,
                'provider' => $payment->provider,
            ]);

            $refund->statusHistories()->create([
                'from_status' => null,
                'to_status' => Refund::STATUS_PENDING_APPROVAL,
                'actor_user_id' => $actor?->getKey(),
                'note' => $reason,
            ]);

            return $refund;
        });
    }

    /**
     * Maker-checker: the approver may not be the requester.
     */
    public function approve(Refund $refund, User $actor): Refund
    {
        return DB::transaction(function () use ($refund, $actor) {
            $locked = Refund::query()->lockForUpdate()->findOrFail($refund->getKey());

            if ($locked->status !== Refund::STATUS_PENDING_APPROVAL) {
                throw new BusinessRuleException('Only a refund awaiting approval can be approved.');
            }

            $this->assertDifferentActor($locked, $actor, 'approve');

            $this->assertStillRefundable($locked);

            $this->transition($locked, Refund::STATUS_APPROVED, $actor, 'Approved', [
                'approved_by' => $actor->getKey(),
                'approved_at' => now(),
            ]);

            return $locked->refresh();
        });
    }

    public function reject(Refund $refund, User $actor, string $reason): Refund
    {
        return DB::transaction(function () use ($refund, $actor, $reason) {
            $locked = Refund::query()->lockForUpdate()->findOrFail($refund->getKey());

            if (! in_array($locked->status, [Refund::STATUS_PENDING_APPROVAL, Refund::STATUS_APPROVED], true)) {
                throw new BusinessRuleException('Only a refund that has not started processing can be rejected.');
            }

            $this->assertDifferentActor($locked, $actor, 'reject');

            $this->transition($locked, Refund::STATUS_REJECTED, $actor, $reason, [
                'rejected_by' => $actor->getKey(),
                'rejected_at' => now(),
                'rejection_reason' => $reason,
            ]);

            return $locked->refresh();
        });
    }

    /**
     * An approved refund enters processing once the operator starts the
     * gateway call or the manual bank transfer.
     */
    public function startProcessing(Refund $refund, User $actor, ?string $manualReference = null, ?string $receiptPath = null): Refund
    {
        return DB::transaction(function () use ($refund, $actor, $manualReference, $receiptPath) {
            $locked = Refund::query()->lockForUpdate()->findOrFail($refund->getKey());

            if ($locked->status !== Refund::STATUS_APPROVED) {
                throw new BusinessRuleException('Only an approved refund can start processing.');
            }

            $this->assertStillRefundable($locked);

            $this->transition($locked, Refund::STATUS_PROCESSING, $actor, 'Refund processing started', [
                'processed_by' => $actor->getKey(),
                'processed_at' => now(),
                'manual_reference' => $manualReference,
                'receipt_path' => $receiptPath,
            ]);

            return $locked->refresh();
        });
    }

    /**
     * Close a processing refund as succeeded. This is the ONLY place where the
     * partner ledger records the refund and the commission reversal.
     */
    public function complete(Refund $refund, User $actor, ?string $manualReference = null, ?string $receiptPath = null): Refund
    {
        return DB::transaction(function () use ($refund, $actor, $manualReference, $receiptPath) {
            $locked = Refund::query()->lockForUpdate()->findOrFail($refund->getKey());

            if ($locked->status === Refund::STATUS_SUCCEEDED) {
                return $locked;
            }

            if ($locked->status !== Refund::STATUS_PROCESSING) {
                throw new BusinessRuleException('Only a refund in processing can be completed.');
            }

            $booking = Booking::query()->lockForUpdate()->findOrFail($locked->booking_id);
            $payment = Payment::query()->lockForUpdate()->findOrFail($locked->payment_id);

            if ($locked->manual_reference === null && $manualReference === null
                && $locked->receipt_path === null && $receiptPath === null
                && $locked->provider_refund_id === null) {
                throw new BusinessRuleException('A bank reference, provider reference or receipt is required to confirm a refund.');
            }

            $this->assertCumulativeWithinPayment($locked, $payment);

            $refundEntry = $this->ledger->recordRefund((int) $locked->getKey(), $booking, (int) $locked->amount_cents);
            $reversal = $this->ledger->recordCommissionReversal((int) $locked->getKey(), $booking, (int) $locked->amount_cents);

            $this->transition($locked, Refund::STATUS_SUCCEEDED, $actor, 'Refund confirmed', [
                'confirmed_by' => $actor->getKey(),
                'confirmed_at' => now(),
                'succeeded_at' => now(),
                'manual_reference' => $locked->manual_reference ?? $manualReference,
                'receipt_path' => $locked->receipt_path ?? $receiptPath,
            ]);

            $this->applyBookingRefundState($booking, $payment);

            DB::afterCommit(fn () => event(new RefundProcessed($locked)));

            return $locked->refresh();
        });
    }

    /**
     * A gateway or bank reported success. Used by webhooks; it still requires
     * evidence and is idempotent.
     */
    public function markSucceededFromProvider(Refund $refund, string $providerRefundId): Refund
    {
        $providerRefundId = trim($providerRefundId);

        if ($providerRefundId === '') {
            throw new BusinessRuleException('A provider refund reference is required to confirm a refund.');
        }

        return DB::transaction(function () use ($refund, $providerRefundId) {
            $locked = Refund::query()->lockForUpdate()->findOrFail($refund->getKey());

            if ($locked->status === Refund::STATUS_SUCCEEDED) {
                return $locked;
            }

            if (! in_array($locked->status, [Refund::STATUS_APPROVED, Refund::STATUS_PROCESSING], true)) {
                throw new BusinessRuleException('This refund cannot be marked as succeeded.');
            }

            $booking = Booking::query()->lockForUpdate()->findOrFail($locked->booking_id);
            $payment = Payment::query()->lockForUpdate()->findOrFail($locked->payment_id);

            $this->assertCumulativeWithinPayment($locked, $payment);

            $this->ledger->recordRefund((int) $locked->getKey(), $booking, (int) $locked->amount_cents);
            $this->ledger->recordCommissionReversal((int) $locked->getKey(), $booking, (int) $locked->amount_cents);

            $this->transition($locked, Refund::STATUS_SUCCEEDED, null, 'Provider confirmed refund', [
                'provider_refund_id' => $providerRefundId,
                'succeeded_at' => now(),
                'processed_at' => $locked->processed_at ?? now(),
            ]);

            $this->applyBookingRefundState($booking, $payment);

            DB::afterCommit(fn () => event(new RefundProcessed($locked)));

            return $locked->refresh();
        });
    }

    public function fail(Refund $refund, ?User $actor, string $reason): Refund
    {
        return DB::transaction(function () use ($refund, $actor, $reason) {
            $locked = Refund::query()->lockForUpdate()->findOrFail($refund->getKey());

            if (! in_array($locked->status, [Refund::STATUS_APPROVED, Refund::STATUS_PROCESSING], true)) {
                throw new BusinessRuleException('Only an approved or processing refund can fail.');
            }

            $this->transition($locked, Refund::STATUS_FAILED, $actor, $reason, [
                'failed_at' => now(),
                'failure_reason' => $reason,
            ]);

            return $locked->refresh();
        });
    }

    /**
     * Cancel before any money left the platform. A processing refund must be
     * failed or completed instead, so a transfer in flight is never forgotten.
     */
    public function cancel(Refund $refund, User $actor, ?string $reason = null): Refund
    {
        return DB::transaction(function () use ($refund, $actor, $reason) {
            $locked = Refund::query()->lockForUpdate()->findOrFail($refund->getKey());

            if (! in_array($locked->status, [Refund::STATUS_PENDING_APPROVAL, Refund::STATUS_APPROVED], true)) {
                throw new BusinessRuleException('Only a refund that has not started processing can be cancelled.');
            }

            $this->transition($locked, Refund::STATUS_CANCELLED, $actor, $reason ?? 'Cancelled', [
                'cancelled_at' => now(),
                'cancellation_reason' => $reason,
            ]);

            return $locked->refresh();
        });
    }

    /**
     * Booking state policy for refunds:
     *
     *  - A partial refund never changes the booking status; `refunded_at` stays
     *    null so reports still show the trip as live.
     *  - A full refund (succeeded refunds >= captured amount) stamps
     *    `refunded_at` and moves a confirmed/completed booking to `refunded`.
     *  - A cancelled booking stays cancelled: the cancellation is the terminal
     *    reason, and `refunded_at` still records that the money went back.
     *
     * Must run inside the transaction that locked the booking.
     */
    private function applyBookingRefundState(Booking $booking, Payment $payment): void
    {
        $refunded = (int) Refund::query()
            ->where('payment_id', $payment->getKey())
            ->where('status', Refund::STATUS_SUCCEEDED)
            ->sum('amount_cents');

        if ($refunded < (int) $payment->amount_cents) {
            return;
        }

        $booking->forceFill(['refunded_at' => now()])->save();

        if (! in_array($booking->status, [Booking::STATUS_CONFIRMED, Booking::STATUS_COMPLETED], true)) {
            return;
        }

        $from = $booking->status;

        $booking->forceFill(['status' => Booking::STATUS_REFUNDED])->save();

        $booking->statusHistories()->create([
            'from_status' => $from,
            'to_status' => Booking::STATUS_REFUNDED,
            'actor_user_id' => null,
            'note' => 'Full refund confirmed',
        ]);
    }

    /**
     * Hotel cancellation policy from the booked room type:
     *  - non_refundable: no automatic refund;
     *  - free_until_deadline: automatic refund only before the configured
     *    deadline (room override, otherwise the platform 72-hour default).
     *
     * Manual exceptions remain possible: finance decides them explicitly.
     */
    public function isPolicyRefundEligible(Booking $booking): bool
    {
        if ($booking->service !== Booking::SERVICE_HOTEL) {
            return true;
        }

        $stay = $booking->hotel()->with('roomType')->first();
        $roomType = $stay?->roomType;

        if ($stay === null || $roomType === null) {
            return true;
        }

        if ($roomType->cancellation_policy === RoomType::CANCELLATION_NON_REFUNDABLE) {
            return false;
        }

        $hours = $roomType->free_cancellation_hours_before
            ?? (int) config('traway.refund.hotel_cutoff_hours', 72);

        $deadline = $stay->check_in->copy()->startOfDay()->subHours(max(1, (int) $hours));

        return now()->lt($deadline);
    }

    /**
     * Refundable balance of one captured payment: captured minus every refund
     * that is still active or already succeeded.
     */
    public function remainingRefundable(Payment $payment): int
    {
        $claimed = (int) Refund::query()
            ->where('payment_id', $payment->getKey())
            ->whereIn('status', array_merge(Refund::ACTIVE_STATUSES, [Refund::STATUS_SUCCEEDED]))
            ->sum('amount_cents');

        return max(0, (int) $payment->amount_cents - $claimed);
    }

    private function assertStillRefundable(Refund $refund): void
    {
        $payment = Payment::query()->lockForUpdate()->findOrFail($refund->payment_id);

        if ($payment->status !== Payment::STATUS_CAPTURED) {
            throw new BusinessRuleException('The payment is no longer refundable.');
        }

        $this->assertCumulativeWithinPayment($refund, $payment);
    }

    /**
     * The sum of all active/succeeded refunds on the payment, excluding this one,
     * plus this amount must not exceed the captured amount.
     */
    private function assertCumulativeWithinPayment(Refund $refund, Payment $payment): void
    {
        $other = (int) Refund::query()
            ->where('payment_id', $payment->getKey())
            ->whereKeyNot($refund->getKey())
            ->whereIn('status', array_merge(Refund::ACTIVE_STATUSES, [Refund::STATUS_SUCCEEDED]))
            ->sum('amount_cents');

        if ($other + (int) $refund->amount_cents > (int) $payment->amount_cents) {
            throw new BusinessRuleException('Cumulative refunds would exceed the captured payment amount.');
        }
    }

    private function assertDifferentActor(Refund $refund, User $actor, string $action): void
    {
        if ($refund->requested_by !== null && (int) $refund->requested_by === (int) $actor->getKey()) {
            throw new BusinessRuleException("The requester cannot {$action} their own refund.");
        }
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function transition(Refund $refund, string $to, ?User $actor, string $note, array $attributes = []): void
    {
        $from = $refund->status;

        $refund->forceFill($attributes + ['status' => $to])->save();

        $refund->statusHistories()->create([
            'from_status' => $from,
            'to_status' => $to,
            'actor_user_id' => $actor?->getKey(),
            'note' => $note,
        ]);
    }

    private function newReference(): string
    {
        do {
            $reference = 'RFD-'.Str::upper(Str::random(10));
        } while (Refund::query()->where('reference', $reference)->exists());

        return $reference;
    }
}
