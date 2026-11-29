<?php

namespace App\Services\Booking;

use App\Exceptions\BusinessRuleException;
use App\Models\Booking;
use App\Models\CheckoutSession;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Checkout sessions are quote snapshots. They hold no inventory and promise no
 * price: every session is revalidated before a booking is created.
 */
class CheckoutService
{
    public function __construct(
        private readonly PricingService $pricing,
        private readonly BookingService $bookings,
    ) {}

    /**
     * @param  array<string, mixed>  $payload
     */
    public function createQuote(
        User $user,
        string $service,
        array $payload,
        ?string $couponCode = null,
        ?string $idempotencyKey = null,
    ): CheckoutSession {
        $key = $idempotencyKey ?? (string) Str::uuid();

        $existing = CheckoutSession::query()
            ->where('user_id', $user->getKey())
            ->where('idempotency_key', $key)
            ->first();

        if ($existing !== null) {
            return $existing;
        }

        $quote = $this->pricing->quote($service, $payload, $user, $couponCode);

        return CheckoutSession::create([
            'user_id' => $user->getKey(),
            'service' => $service,
            'status' => CheckoutSession::STATUS_OPEN,
            'idempotency_key' => $key,
            'quote' => $quote,
            'quoted_total_cents' => (int) $quote['pricing']['total_cents'],
            'service_payload' => $quote['selection'],
            'expires_at' => now()->addMinutes((int) config('traway.booking.checkout_ttl_minutes', 60)),
        ]);
    }

    /**
     * Re-price the exact selection. A change moves the session to
     * `price_changed`; the customer must accept before paying.
     */
    public function revalidate(CheckoutSession $session, User $user): CheckoutSession
    {
        return DB::transaction(function () use ($session, $user) {
            $locked = CheckoutSession::query()->lockForUpdate()->findOrFail($session->getKey());

            $this->assertOwner($locked, $user);

            if (in_array($locked->status, [CheckoutSession::STATUS_COMPLETED, CheckoutSession::STATUS_ABANDONED], true)) {
                throw new BusinessRuleException('This checkout session is closed.');
            }

            if ($locked->expires_at !== null && $locked->expires_at->isPast()) {
                $locked->forceFill([
                    'status' => CheckoutSession::STATUS_ABANDONED,
                    'abandoned_at' => now(),
                ])->save();

                throw new BusinessRuleException('This checkout session has expired. Please start again.');
            }

            $payload = $locked->service_payload ?? ($locked->quote['selection'] ?? []);

            if (! is_array($payload) || $payload === []) {
                throw new BusinessRuleException('This checkout session has no service selection.');
            }

            $fresh = $this->pricing->quote(
                (string) $locked->service,
                $payload,
                $user,
                $locked->quote['pricing']['coupon_code'] ?? null,
            );

            $total = (int) $fresh['pricing']['total_cents'];

            if ($total === (int) $locked->quoted_total_cents) {
                $locked->forceFill([
                    'status' => CheckoutSession::STATUS_OPEN,
                    'revalidated_total_cents' => $total,
                    'revalidated_at' => now(),
                    'quote' => $fresh,
                ])->save();

                return $locked->refresh();
            }

            $locked->forceFill([
                'status' => CheckoutSession::STATUS_PRICE_CHANGED,
                'revalidated_total_cents' => $total,
                'price_changed_at' => now(),
                'revalidated_at' => now(),
                'quote' => $fresh,
            ])->save();

            return $locked->refresh();
        });
    }

    /**
     * The customer accepts the new total explicitly.
     */
    public function acceptPrice(CheckoutSession $session, User $user): CheckoutSession
    {
        return DB::transaction(function () use ($session, $user) {
            $locked = CheckoutSession::query()->lockForUpdate()->findOrFail($session->getKey());

            $this->assertOwner($locked, $user);

            if ($locked->revalidated_total_cents === null || $locked->revalidated_total_cents === $locked->quoted_total_cents) {
                throw new BusinessRuleException('The price has not changed.');
            }

            $locked->forceFill([
                'quoted_total_cents' => $locked->revalidated_total_cents,
                'price_change_accepted_at' => now(),
                'accepted_price_by' => $user->getKey(),
                'status' => CheckoutSession::STATUS_OPEN,
            ])->save();

            return $locked->refresh();
        });
    }

    /**
     * Create the booking from an accepted, revalidated session.
     */
    public function start(CheckoutSession $session, User $user): Booking
    {
        $locked = CheckoutSession::query()->findOrFail($session->getKey());

        $this->assertOwner($locked, $user);

        if (! $locked->canProceedToPayment()) {
            throw new BusinessRuleException('The new price must be accepted before payment.');
        }

        return $this->bookings->createFromCheckout($locked, $user);
    }

    public function abandon(CheckoutSession $session, User $user): CheckoutSession
    {
        $locked = CheckoutSession::query()->lockForUpdate()->findOrFail($session->getKey());

        $this->assertOwner($locked, $user);

        if ($locked->status === CheckoutSession::STATUS_COMPLETED) {
            throw new BusinessRuleException('A completed checkout cannot be abandoned.');
        }

        if ($locked->status !== CheckoutSession::STATUS_ABANDONED) {
            $locked->forceFill([
                'status' => CheckoutSession::STATUS_ABANDONED,
                'abandoned_at' => now(),
            ])->save();
        }

        return $locked->refresh();
    }

    private function assertOwner(CheckoutSession $session, User $user): void
    {
        if ((int) $session->user_id !== (int) $user->getKey()) {
            abort(404);
        }
    }
}
