<?php

namespace App\Services\Booking;

use App\Events\Bookings\BookingCancelled;
use App\Events\Bookings\BookingConfirmed;
use App\Exceptions\BusinessRuleException;
use App\Exceptions\PriceChangedException;
use App\Models\Booking;
use App\Models\CheckoutSession;
use App\Models\Coupon;
use App\Models\CouponRedemption;
use App\Models\EsimOrder;
use App\Models\HotelBooking;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\RoomRate;
use App\Models\TourBooking;
use App\Models\TourSlot;
use App\Models\User;
use App\Models\VisaApplication;
use App\Models\VisaOffering;
use App\Services\Finance\PartnerLedgerService;
use App\Services\Finance\RefundService;
use App\Services\Support\NotificationService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class BookingService
{
    private const REFERENCE_ALPHABET = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ';

    public function __construct(
        private readonly PricingService $pricing,
        private readonly PartnerLedgerService $ledger,
        private readonly RefundService $refunds,
        private readonly NotificationService $notifications) {}

    /**
     * Create the booking and reserve limited inventory. Must be called after
     * the checkout quote has been revalidated and, if changed, accepted.
     */
    public function createFromCheckout(CheckoutSession $session, User $user): Booking
    {
        try {
            return $this->createFromCheckoutInTransaction($session, $user);
        } catch (PriceChangedException $e) {
            // The write transaction rolled back (no booking, no inventory hold),
            // so persist the price-change state separately: the customer must
            // see the new total and explicitly accept it.
            CheckoutSession::query()
                ->whereKey($session->getKey())
                ->update([
                    'status' => CheckoutSession::STATUS_PRICE_CHANGED,
                    'revalidated_total_cents' => $e->revalidatedTotalCents,
                    'price_changed_at' => now(),
                    'revalidated_at' => now(),
                ]);

            throw $e;
        }
    }

    private function createFromCheckoutInTransaction(CheckoutSession $session, User $user): Booking
    {
        return DB::transaction(function () use ($session, $user) {
            $locked = CheckoutSession::query()->lockForUpdate()->findOrFail($session->getKey());

            if ((int) $locked->user_id !== (int) $user->getKey()) {
                abort(404);
            }

            if ($locked->booking_id !== null) {
                $existing = Booking::query()->find($locked->booking_id);

                if ($existing !== null) {
                    return $existing->load($this->bookingRelations());
                }
            }

            if (in_array($locked->status, [CheckoutSession::STATUS_ABANDONED, CheckoutSession::STATUS_COMPLETED], true)) {
                throw new BusinessRuleException('This checkout session can no longer be used.');
            }

            if ($locked->expires_at !== null && $locked->expires_at->isPast()) {
                $locked->forceFill(['status' => CheckoutSession::STATUS_ABANDONED, 'abandoned_at' => now()])->save();
                throw new BusinessRuleException('This checkout session has expired. Please start again.');
            }

            $payload = $locked->service_payload ?? ($locked->quote['selection'] ?? []);

            if (! is_array($payload) || $payload === []) {
                throw new BusinessRuleException('The checkout session has no service selection.');
            }

            $fresh = $this->pricing->quote(
                (string) $locked->service,
                $payload,
                $user,
                $locked->quote['pricing']['coupon_code'] ?? null,
            );

            $freshTotal = (int) $fresh['pricing']['total_cents'];
            $expected = $locked->price_change_accepted_at !== null
                ? (int) ($locked->revalidated_total_cents ?? $locked->quoted_total_cents)
                : (int) $locked->quoted_total_cents;

            if ($freshTotal !== $expected) {
                $locked->forceFill([
                    'status' => CheckoutSession::STATUS_PRICE_CHANGED,
                    'revalidated_total_cents' => $freshTotal,
                    'price_changed_at' => now(),
                    'revalidated_at' => now(),
                ])->save();

                throw new PriceChangedException($expected, $freshTotal);
            }

            $pricing = $fresh['pricing'];
            $booking = $this->createBookingRecord($locked, $user, $fresh);

            $this->reserveInventory($booking, $fresh);
            $this->redeemCoupon($booking, $user, $pricing);

            $locked->forceFill([
                'booking_id' => $booking->getKey(),
                'status' => CheckoutSession::STATUS_AWAITING_PAYMENT,
            ])->save();

            $booking->statusHistories()->create([
                'from_status' => null,
                'to_status' => Booking::STATUS_PENDING_PAYMENT,
                'actor_user_id' => $user->getKey(),
                'note' => 'Booking created from checkout '.$locked->idempotency_key,
            ]);

            return $booking->load($this->bookingRelations());
        });
    }

    /**
     * Confirm a booking only after an authoritative captured payment exists.
     * A free (zero-total) booking may be confirmed explicitly.
     */
    public function confirm(Booking $booking, ?Payment $payment = null, ?User $actor = null): Booking
    {
        return DB::transaction(function () use ($booking, $payment, $actor) {
            $locked = Booking::query()->lockForUpdate()->findOrFail($booking->getKey());

            if ($locked->status === Booking::STATUS_CONFIRMED) {
                return $locked;
            }

            if ($locked->status !== Booking::STATUS_PENDING_PAYMENT) {
                throw new BusinessRuleException('Only a pending-payment booking can be confirmed.');
            }

            if ($locked->expires_at !== null && $locked->expires_at->isPast()) {
                throw new BusinessRuleException('This booking has expired.');
            }

            if ((int) $locked->total_cents > 0) {
                if ($payment === null) {
                    throw new BusinessRuleException('A captured payment is required to confirm this booking.');
                }

                $payment = Payment::query()->lockForUpdate()->findOrFail($payment->getKey());

                if ((int) $payment->booking_id !== (int) $locked->getKey()) {
                    throw new BusinessRuleException('The payment does not belong to this booking.');
                }

                if ($payment->status !== Payment::STATUS_CAPTURED) {
                    throw new BusinessRuleException('The payment has not been captured.');
                }

                if ((int) $payment->amount_cents < (int) $locked->total_cents) {
                    throw new BusinessRuleException('The captured amount is lower than the booking total.');
                }

                if ($payment->currency !== $locked->currency) {
                    throw new BusinessRuleException('The payment currency does not match the booking.');
                }
            }

            $from = $locked->status;
            $locked->forceFill([
                'status' => Booking::STATUS_CONFIRMED,
                'confirmed_at' => now(),
                'confirmed_by' => $actor?->getKey(),
            ])->save();

            $locked->statusHistories()->create([
                'from_status' => $from,
                'to_status' => Booking::STATUS_CONFIRMED,
                'actor_user_id' => $actor?->getKey(),
                'note' => 'Payment confirmed',
            ]);

            if ($locked->checkout_session_id !== null) {
                CheckoutSession::query()
                    ->whereKey($locked->checkout_session_id)
                    ->update(['status' => CheckoutSession::STATUS_COMPLETED, 'completed_at' => now()]);
            }

            // Partner ledger is written only when money is confirmed.
            $this->ledger->recordBookingSale($locked, $actor?->getKey());

            DB::afterCommit(fn () => event(new BookingConfirmed($locked, $payment)));

            return $locked->refresh()->load($this->bookingRelations());
        });
    }

    /**
     * Cancel a booking and release its inventory. If it was paid, a refund is
     * requested (pending approval); cancellation never pretends the refund is done.
     */
    public function cancel(Booking $booking, User $actor, string $reason, bool $requestRefund = true): Booking
    {
        return DB::transaction(function () use ($booking, $actor, $reason, $requestRefund) {
            $locked = Booking::query()->lockForUpdate()->findOrFail($booking->getKey());

            if ($locked->status === Booking::STATUS_CANCELLED) {
                return $locked;
            }

            if (in_array($locked->status, [Booking::STATUS_COMPLETED, Booking::STATUS_REFUNDED, Booking::STATUS_EXPIRED], true)) {
                throw new BusinessRuleException('This booking can no longer be cancelled.');
            }

            $from = $locked->status;
            $wasConfirmed = $from === Booking::STATUS_CONFIRMED;

            $locked->forceFill([
                'status' => Booking::STATUS_CANCELLED,
                'cancelled_at' => now(),
                'cancelled_by' => $actor->getKey(),
                'cancellation_reason' => $reason,
            ])->save();

            $this->releaseInventory($locked);
            $this->releaseCoupon($locked);

            $locked->statusHistories()->create([
                'from_status' => $from,
                'to_status' => Booking::STATUS_CANCELLED,
                'actor_user_id' => $actor->getKey(),
                'note' => $reason,
            ]);

            if ($wasConfirmed && $requestRefund) {
                $payment = Payment::query()
                    ->where('booking_id', $locked->getKey())
                    ->where('status', Payment::STATUS_CAPTURED)
                    ->latest('id')
                    ->first();

                if ($payment !== null && $this->refunds->isPolicyRefundEligible($locked)) {
                    $this->refunds->requestForBooking(
                        $locked,
                        $payment,
                        (int) $payment->amount_cents,
                        $reason,
                        Refund::TYPE_POLICY_AUTOMATIC,
                        $actor,
                    );
                }
            }

            DB::afterCommit(fn () => event(new BookingCancelled($locked, $actor, $reason)));

            return $locked->refresh()->load($this->bookingRelations());
        });
    }

    /**
     * Expire pending-payment bookings whose inventory hold has elapsed.
     */
    public function expireDue(int $limit = 200): int
    {
        $ids = Booking::query()
            ->where('status', Booking::STATUS_PENDING_PAYMENT)
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', now())
            ->orderBy('id')
            ->limit($limit)
            ->pluck('id');

        $expired = 0;

        foreach ($ids as $id) {
            DB::transaction(function () use ($id, &$expired) {
                $booking = Booking::query()->lockForUpdate()->find($id);

                if ($booking === null || $booking->status !== Booking::STATUS_PENDING_PAYMENT) {
                    return;
                }

                if ($booking->expires_at === null || $booking->expires_at->isFuture()) {
                    return;
                }

                $booking->forceFill([
                    'status' => Booking::STATUS_EXPIRED,
                    'cancelled_at' => now(),
                    'cancellation_reason' => 'Payment window expired',
                ])->save();

                $this->releaseInventory($booking);
                $this->releaseCoupon($booking);

                $booking->statusHistories()->create([
                    'from_status' => Booking::STATUS_PENDING_PAYMENT,
                    'to_status' => Booking::STATUS_EXPIRED,
                    'actor_user_id' => null,
                    'note' => 'Payment window expired',
                ]);

                Payment::query()
                    ->where('booking_id', $booking->getKey())
                    ->where('status', Payment::STATUS_PENDING)
                    ->update([
                        'status' => Payment::STATUS_FAILED,
                        'failed_at' => now(),
                        'failure_code' => 'booking_expired',
                    ]);

                $this->notifications->send(
                    $booking->user,
                    'booking.expired',
                    'Booking expired',
                    'Your booking '.$booking->reference.' expired before payment.',
                    ['booking_id' => $booking->getKey()],
                );

                $expired++;
            });
        }

        return $expired;
    }

    /**
     * @param  array<string, mixed>  $quote
     */
    private function createBookingRecord(CheckoutSession $session, User $user, array $quote): Booking
    {
        $pricing = $quote['pricing'];

        return Booking::create([
            'reference' => $this->newReference((string) $quote['service']),
            'service' => $quote['service'],
            'user_id' => $user->getKey(),
            'organization_id' => $quote['organization_id'],
            'hotel_id' => $quote['hotel_id'],
            'checkout_session_id' => $session->getKey(),
            'status' => Booking::STATUS_PENDING_PAYMENT,
            'subtotal_cents' => $pricing['subtotal_cents'],
            'taxes_cents' => $pricing['taxes_cents'],
            'fees_cents' => $pricing['fees_cents'],
            'discount_cents' => $pricing['discount_cents'],
            'total_cents' => $pricing['total_cents'],
            'currency' => $pricing['currency'],
            'coupon_id' => $pricing['coupon_id'],
            'coupon_code' => $pricing['coupon_code'],
            'commission_rate_bp' => $pricing['commission_rate_bp'],
            'commission_cents' => $pricing['commission_cents'],
            'partner_net_cents' => $pricing['partner_net_cents'],
            'contact_name' => $user->name,
            'contact_email' => $user->email,
            'contact_phone' => $user->phone,
            'expires_at' => now()->addMinutes((int) config('traway.booking.payment_window_minutes', 30)),
            'metadata' => ['quote' => $quote['snapshot']],
        ]);
    }

    /**
     * @param  array<string, mixed>  $quote
     */
    private function reserveInventory(Booking $booking, array $quote): void
    {
        $selection = $quote['selection'];

        match ($booking->service) {
            Booking::SERVICE_TOUR => $this->reserveTour($booking, $selection),
            Booking::SERVICE_HOTEL => $this->reserveHotel($booking, $selection),
            Booking::SERVICE_VISA => $this->reserveVisa($booking, $selection, $quote),
            Booking::SERVICE_ESIM => $this->reserveEsim($booking, $selection),
            default => throw new BusinessRuleException('This service cannot be booked yet.'),
        };
    }

    /**
     * @param  array<string, mixed>  $selection
     */
    private function reserveTour(Booking $booking, array $selection): void
    {
        $slot = TourSlot::query()->lockForUpdate()->findOrFail((int) $selection['tour_slot_id']);

        if ((int) $slot->tour_id !== (int) $selection['tour_id']) {
            throw new BusinessRuleException('The selected slot does not belong to this tour.');
        }

        $seats = (int) $selection['participants'] + (int) $selection['child_participants'];

        if ($slot->status !== TourSlot::STATUS_OPEN || $slot->starts_at->isPast()) {
            throw new BusinessRuleException('This departure is no longer bookable.');
        }

        if ((int) $slot->booked_count + $seats > (int) $slot->capacity) {
            throw new BusinessRuleException('Not enough seats remain on this departure.');
        }

        $slot->increment('booked_count', $seats);

        TourBooking::create([
            'booking_id' => $booking->getKey(),
            'tour_id' => (int) $selection['tour_id'],
            'tour_slot_id' => (int) $selection['tour_slot_id'],
            'pickup_point_id' => $selection['pickup_point_id'] ?? null,
            'participants' => (int) $selection['participants'],
            'child_participants' => (int) $selection['child_participants'],
        ]);
    }

    /**
     * @param  array<string, mixed>  $selection
     */
    private function reserveHotel(Booking $booking, array $selection): void
    {
        $checkIn = CarbonImmutable::parse($selection['check_in'])->startOfDay();
        $checkOut = CarbonImmutable::parse($selection['check_out'])->startOfDay();
        $rooms = (int) $selection['rooms'];
        $dates = [];

        for ($day = $checkIn; $day->lt($checkOut); $day = $day->addDay()) {
            $dates[] = $day->toDateString();
        }

        $rates = RoomRate::query()
            ->where('room_type_id', (int) $selection['room_type_id'])
            ->whereIn('date', $dates)
            ->orderBy('date')
            ->lockForUpdate()
            ->get()
            ->keyBy(fn (RoomRate $rate) => $rate->date->toDateString());

        foreach ($dates as $date) {
            $rate = $rates->get($date);

            if ($rate === null || $rate->is_stop_sell || (int) $rate->available_units < $rooms) {
                throw new BusinessRuleException("The room is no longer available on {$date}.");
            }
        }

        foreach ($rates as $rate) {
            $rate->decrement('available_units', $rooms);
        }

        HotelBooking::create([
            'booking_id' => $booking->getKey(),
            'hotel_id' => (int) $selection['hotel_id'],
            'room_type_id' => (int) $selection['room_type_id'],
            'check_in' => $selection['check_in'],
            'check_out' => $selection['check_out'],
            'nights' => (int) $selection['nights'],
            'adults' => (int) $selection['adults'],
            'children' => (int) $selection['children'],
            'rooms' => $rooms,
            'payment_timing' => (string) $selection['payment_timing'],
            'special_requests' => $selection['special_requests'] ?? [],
            'guest_name' => $booking->contact_name,
        ]);
    }

    /**
     * @param  array<string, mixed>  $selection
     * @param  array<string, mixed>  $quote
     */
    private function reserveVisa(Booking $booking, array $selection, array $quote): void
    {
        $offering = VisaOffering::query()->available()->findOrFail((int) $selection['visa_offering_id']);

        VisaApplication::create([
            'booking_id' => $booking->getKey(),
            'user_id' => $booking->user_id,
            'visa_offering_id' => $offering->getKey(),
            'organization_id' => $offering->organization_id,
            'status' => VisaApplication::STATUS_SUBMITTED,
            'applicant_name' => (string) ($selection['applicant_name'] ?? $booking->contact_name ?? ''),
            'passport_number' => $selection['passport_number'] ?? null,
            'passport_expires_at' => $selection['passport_expires_at'] ?? null,
            'nationality' => $selection['nationality'] ?? null,
            'price_cents' => (int) $offering->price_cents,
            'expected_days_min' => $offering->expected_days_min,
            'expected_days_max' => $offering->expected_days_max,
            'submitted_at' => now(),
        ]);
    }

    /**
     * @param  array<string, mixed>  $selection
     */
    private function reserveEsim(Booking $booking, array $selection): void
    {
        EsimOrder::create([
            'booking_id' => $booking->getKey(),
            'esim_package_id' => (int) $selection['esim_package_id'],
            'status' => EsimOrder::STATUS_PENDING,
        ]);
    }

    /**
     * @param  array<string, mixed>  $pricing
     */
    private function redeemCoupon(Booking $booking, User $user, array $pricing): void
    {
        if (empty($pricing['coupon_id'])) {
            return;
        }

        $coupon = Coupon::query()->lockForUpdate()->find($pricing['coupon_id']);

        if ($coupon === null || ! $coupon->isWithinWindow() || ! $coupon->hasRemainingUsage()) {
            throw new BusinessRuleException('The coupon is no longer valid.');
        }

        if ($coupon->max_usage !== null) {
            $updated = Coupon::query()
                ->whereKey($coupon->getKey())
                ->whereColumn('usage_count', '<', 'max_usage')
                ->increment('usage_count');

            if ($updated === 0) {
                throw new BusinessRuleException('The coupon has reached its usage limit.');
            }
        } else {
            $coupon->increment('usage_count');
        }

        CouponRedemption::create([
            'coupon_id' => $coupon->getKey(),
            'booking_id' => $booking->getKey(),
            'user_id' => $user->getKey(),
            'discount_cents' => (int) $pricing['coupon_discount_cents'],
        ]);
    }

    private function releaseCoupon(Booking $booking): void
    {
        $redemption = CouponRedemption::query()
            ->where('booking_id', $booking->getKey())
            ->whereNull('released_at')
            ->lockForUpdate()
            ->first();

        if ($redemption === null) {
            return;
        }

        $redemption->forceFill(['released_at' => now()])->save();

        Coupon::query()
            ->whereKey($redemption->coupon_id)
            ->where('usage_count', '>', 0)
            ->decrement('usage_count');
    }

    public function releaseInventory(Booking $booking): void
    {
        $metadata = $booking->metadata ?? [];

        if (! empty($metadata['inventory_released_at'])) {
            return;
        }

        if ($booking->service === Booking::SERVICE_TOUR) {
            $stay = TourBooking::query()->where('booking_id', $booking->getKey())->first();

            if ($stay !== null) {
                $seats = (int) $stay->participants + (int) $stay->child_participants;
                TourSlot::query()
                    ->whereKey($stay->tour_slot_id)
                    ->update([
                        'booked_count' => DB::raw('CASE WHEN booked_count >= '.$seats.' THEN booked_count - '.$seats.' ELSE 0 END'),
                    ]);
            }
        }

        if ($booking->service === Booking::SERVICE_HOTEL) {
            $stay = HotelBooking::query()->where('booking_id', $booking->getKey())->first();

            if ($stay !== null) {
                $dates = [];
                $day = CarbonImmutable::parse($stay->check_in);
                $end = CarbonImmutable::parse($stay->check_out);

                for (; $day->lt($end); $day = $day->addDay()) {
                    $dates[] = $day->toDateString();
                }

                RoomRate::query()
                    ->where('room_type_id', $stay->room_type_id)
                    ->whereIn('date', $dates)
                    ->update(['available_units' => DB::raw('available_units + '.(int) $stay->rooms)]);
            }
        }

        $metadata['inventory_released_at'] = now()->toIso8601String();
        $booking->forceFill(['metadata' => $metadata])->saveQuietly();
    }

    /**
     * @return array<int, string>
     */
    public function bookingRelations(): array
    {
        return [
            'flight.segments',
            'flight.passengers',
            'hotel.roomType',
            'hotelProperty',
            'tour.slot',
            'tour.tour',
            'tour.pickupPoint',
            'esim.package',
            'visaApplication.documents',
            'payments',
            'refunds',
            'statusHistories',
        ];
    }

    private function newReference(string $service): string
    {
        $prefix = match ($service) {
            Booking::SERVICE_FLIGHT => 'FLT',
            Booking::SERVICE_HOTEL => 'HTL',
            Booking::SERVICE_TOUR => 'TUR',
            Booking::SERVICE_ESIM => 'ESM',
            Booking::SERVICE_VISA => 'VIS',
            default => 'BKG',
        };

        do {
            $reference = 'TRW-'.$prefix.'-'.$this->randomCode(8);
        } while (Booking::query()->where('reference', $reference)->exists());

        return $reference;
    }

    private function randomCode(int $length): string
    {
        $code = '';
        $max = strlen(self::REFERENCE_ALPHABET) - 1;

        for ($i = 0; $i < $length; $i++) {
            $code .= self::REFERENCE_ALPHABET[random_int(0, $max)];
        }

        return $code;
    }
}
