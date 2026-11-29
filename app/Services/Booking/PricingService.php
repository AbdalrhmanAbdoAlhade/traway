<?php

namespace App\Services\Booking;

use App\Exceptions\BusinessRuleException;
use App\Exceptions\ProviderUnavailableException;
use App\Models\Coupon;
use App\Models\CouponRedemption;
use App\Models\EsimPackage;
use App\Models\Hotel;
use App\Models\Organization;
use App\Models\PlatformSetting;
use App\Models\RoomRate;
use App\Models\RoomType;
use App\Models\Tour;
use App\Models\TourPickupPoint;
use App\Models\TourSlot;
use App\Models\User;
use App\Models\VisaOffering;
use App\Support\Money;
use App\Support\Text;
use Carbon\CarbonImmutable;

/**
 * Single source of truth for prices.
 *
 * A quote is only a snapshot. It never holds inventory and never promises a
 * fare; checkout must revalidate it before a booking is created.
 */
class PricingService
{
    public const SERVICES = ['tour', 'hotel', 'visa', 'esim', 'flight'];

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function quote(string $service, array $payload, ?User $user = null, ?string $couponCode = null): array
    {
        if (! in_array($service, self::SERVICES, true)) {
            throw new BusinessRuleException('Unsupported service.');
        }

        return match ($service) {
            'tour' => $this->tour($payload, $user, $couponCode),
            'hotel' => $this->hotel($payload, $user, $couponCode),
            'visa' => $this->visa($payload, $user, $couponCode),
            'esim' => $this->esim($payload, $user, $couponCode),
            'flight' => throw new ProviderUnavailableException(
                'Flight search and booking are unavailable until a flight provider is connected.',
                'flights'
            ),
        };
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function tour(array $payload, ?User $user, ?string $couponCode): array
    {
        $tourId = (int) ($payload['tour_id'] ?? 0);
        $slotId = (int) ($payload['tour_slot_id'] ?? 0);
        $adults = (int) ($payload['participants'] ?? 0);
        $children = (int) ($payload['child_participants'] ?? 0);
        $pickupId = isset($payload['pickup_point_id']) ? (int) $payload['pickup_point_id'] : null;

        if ($tourId <= 0 || $slotId <= 0) {
            throw new BusinessRuleException('A tour and a departure slot are required.');
        }

        $maxParticipants = (int) config('traway.booking.max_tour_participants', 50);

        if ($adults < 1 || $adults > $maxParticipants) {
            throw new BusinessRuleException('The number of adult participants is invalid.');
        }

        if ($children < 0 || $children > $maxParticipants || $adults + $children > $maxParticipants) {
            throw new BusinessRuleException('The number of child participants is invalid.');
        }

        $tour = Tour::query()
            ->published()
            ->with('organization')
            ->findOrFail($tourId);

        $slot = TourSlot::query()
            ->where('tour_id', $tour->getKey())
            ->whereKey($slotId)
            ->firstOrFail();

        if ($slot->status !== TourSlot::STATUS_OPEN || $slot->starts_at->isPast()) {
            throw new BusinessRuleException('This departure is not open for booking.');
        }

        $seats = $adults + $children;

        if ($slot->remainingSeats() < $seats) {
            throw new BusinessRuleException('Not enough seats remain on this departure.');
        }

        if ($tour->group_size_max !== null && $seats > (int) $tour->group_size_max) {
            throw new BusinessRuleException('This tour accepts at most '.$tour->group_size_max.' participants per booking.');
        }

        $pickup = null;

        if ($pickupId !== null) {
            $pickup = TourPickupPoint::query()
                ->where('tour_id', $tour->getKey())
                ->whereKey($pickupId)
                ->first();

            if ($pickup === null) {
                throw new BusinessRuleException('The selected pickup point does not belong to this tour.');
            }
        }

        $childPrice = (int) ($tour->child_price_cents ?? $tour->price_cents);
        $subtotal = ((int) $tour->price_cents * $adults) + ($childPrice * $children);

        $pricing = $this->price($subtotal, $tour->organization, $user, $couponCode, 'tour');

        return [
            'service' => 'tour',
            'selection' => [
                'tour_id' => (int) $tour->getKey(),
                'tour_slot_id' => (int) $slot->getKey(),
                'participants' => $adults,
                'child_participants' => $children,
                'pickup_point_id' => $pickup?->getKey(),
            ],
            'organization_id' => (int) $tour->organization_id,
            'hotel_id' => null,
            'pricing' => $pricing,
            'snapshot' => [
                'tour' => [
                    'id' => (int) $tour->getKey(),
                    'title' => Text::label($tour->title),
                    'destination_city' => $tour->destination_city,
                ],
                'slot' => [
                    'id' => (int) $slot->getKey(),
                    'starts_at' => $slot->starts_at->toIso8601String(),
                ],
                'pickup_point' => $pickup === null ? null : [
                    'id' => (int) $pickup->getKey(),
                    'name' => Text::label($pickup->name),
                ],
                'unit_price_cents' => (int) $tour->price_cents,
                'child_unit_price_cents' => $childPrice,
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function hotel(array $payload, ?User $user, ?string $couponCode): array
    {
        $hotelId = (int) ($payload['hotel_id'] ?? 0);
        $roomTypeId = (int) ($payload['room_type_id'] ?? 0);
        $rooms = (int) ($payload['rooms'] ?? 1);
        $adults = (int) ($payload['adults'] ?? 1);
        $children = (int) ($payload['children'] ?? 0);
        $paymentTiming = (string) ($payload['payment_timing'] ?? 'pay_now');

        if ($hotelId <= 0 || $roomTypeId <= 0) {
            throw new BusinessRuleException('A hotel and a room type are required.');
        }

        if (! in_array($paymentTiming, ['pay_now', 'pay_at_hotel'], true)) {
            throw new BusinessRuleException('The payment timing is invalid.');
        }

        $maxRooms = (int) config('traway.booking.max_hotel_rooms', 10);

        if ($rooms < 1 || $rooms > $maxRooms) {
            throw new BusinessRuleException('The number of rooms is invalid.');
        }

        $checkIn = CarbonImmutable::parse((string) ($payload['check_in'] ?? ''))->startOfDay();
        $checkOut = CarbonImmutable::parse((string) ($payload['check_out'] ?? ''))->startOfDay();

        if ($checkOut->lte($checkIn)) {
            throw new BusinessRuleException('The check-out date must be after the check-in date.');
        }

        $nights = (int) $checkIn->diffInDays($checkOut);

        if ($nights > (int) config('traway.booking.max_hotel_nights', 30)) {
            throw new BusinessRuleException('The stay is longer than the maximum allowed.');
        }

        $hotel = Hotel::query()->published()->with('organization')->findOrFail($hotelId);

        $roomType = RoomType::query()
            ->where('hotel_id', $hotel->getKey())
            ->where('is_active', true)
            ->findOrFail($roomTypeId);

        if ($adults > (int) $roomType->max_adults * $rooms
            || $children > (int) $roomType->max_children * $rooms
            || ($adults + $children) > (int) $roomType->max_occupancy * $rooms) {
            throw new BusinessRuleException('The selected room type cannot accommodate this party.');
        }

        if ($paymentTiming === 'pay_at_hotel' && ! $roomType->allows_pay_at_hotel) {
            throw new BusinessRuleException('This room type requires payment now.');
        }

        $dates = [];

        for ($day = $checkIn; $day->lt($checkOut); $day = $day->addDay()) {
            $dates[] = $day->toDateString();
        }

        $rates = RoomRate::query()
            ->where('room_type_id', $roomType->getKey())
            ->whereIn('date', $dates)
            ->get()
            ->keyBy(fn (RoomRate $rate) => $rate->date->toDateString());

        $subtotal = 0;
        $nightly = [];

        foreach ($dates as $date) {
            $rate = $rates->get($date);

            if ($rate === null) {
                throw new BusinessRuleException("No rate is configured for {$date}.");
            }

            if ($rate->is_stop_sell || $rate->available_units < $rooms) {
                throw new BusinessRuleException("The selected room type is not available on {$date}.");
            }

            $line = (int) $rate->price_cents * $rooms;
            $subtotal += $line;
            $nightly[] = [
                'date' => $date,
                'price_cents' => (int) $rate->price_cents,
                'rooms' => $rooms,
                'line_total_cents' => $line,
            ];
        }

        $payNowDiscount = 0;

        if ($paymentTiming === 'pay_now' && $roomType->pay_now_discount_bp !== null) {
            $payNowDiscount = Money::bp($subtotal, (int) $roomType->pay_now_discount_bp);
        }

        $specialRequests = $payload['special_requests'] ?? [];
        $allowedRequests = ['high_floor', 'big_bed', 'late_arrival', 'quiet_room'];

        if (! is_array($specialRequests) || array_diff($specialRequests, $allowedRequests) !== []) {
            throw new BusinessRuleException('One or more hotel special requests are invalid.');
        }

        $pricing = $this->price($subtotal, $hotel->organization, $user, $couponCode, 'hotel', $payNowDiscount);

        return [
            'service' => 'hotel',
            'selection' => [
                'hotel_id' => (int) $hotel->getKey(),
                'room_type_id' => (int) $roomType->getKey(),
                'check_in' => $checkIn->toDateString(),
                'check_out' => $checkOut->toDateString(),
                'nights' => $nights,
                'rooms' => $rooms,
                'adults' => $adults,
                'children' => $children,
                'payment_timing' => $paymentTiming,
                'special_requests' => array_values(array_unique($specialRequests)),
            ],
            'organization_id' => (int) $hotel->organization_id,
            'hotel_id' => (int) $hotel->getKey(),
            'pricing' => $pricing,
            'snapshot' => [
                'hotel' => [
                    'id' => (int) $hotel->getKey(),
                    'name' => Text::label($hotel->name),
                    'city' => $hotel->city,
                ],
                'room_type' => [
                    'id' => (int) $roomType->getKey(),
                    'name' => Text::label($roomType->name),
                    'cancellation_policy' => $roomType->cancellation_policy,
                    'free_cancellation_hours_before' => $roomType->free_cancellation_hours_before,
                ],
                'nightly' => $nightly,
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function visa(array $payload, ?User $user, ?string $couponCode): array
    {
        $offeringId = (int) ($payload['visa_offering_id'] ?? 0);

        if ($offeringId <= 0) {
            throw new BusinessRuleException('A visa offering is required.');
        }

        $offering = VisaOffering::query()->available()->with('organization')->findOrFail($offeringId);
        $pricing = $this->price((int) $offering->price_cents, $offering->organization, $user, $couponCode, 'visa');

        return [
            'service' => 'visa',
            'selection' => [
                'visa_offering_id' => (int) $offering->getKey(),
                'applicant_name' => isset($payload['applicant_name']) ? (string) $payload['applicant_name'] : null,
                'passport_number' => isset($payload['passport_number']) ? (string) $payload['passport_number'] : null,
                'passport_expires_at' => isset($payload['passport_expires_at']) ? (string) $payload['passport_expires_at'] : null,
                'nationality' => isset($payload['nationality']) ? (string) $payload['nationality'] : null,
            ],
            'organization_id' => $offering->organization_id,
            'hotel_id' => null,
            'pricing' => $pricing,
            'snapshot' => [
                'offering' => [
                    'id' => (int) $offering->getKey(),
                    'name' => Text::label($offering->name),
                    'country_code' => $offering->country_code,
                    'visa_type' => $offering->visa_type,
                    'expected_days_min' => $offering->expected_days_min,
                    'expected_days_max' => $offering->expected_days_max,
                ],
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function esim(array $payload, ?User $user, ?string $couponCode): array
    {
        $packageId = (int) ($payload['esim_package_id'] ?? 0);

        if ($packageId <= 0) {
            throw new BusinessRuleException('An eSIM package is required.');
        }

        $package = EsimPackage::query()->active()->findOrFail($packageId);
        $pricing = $this->price((int) $package->sale_price_cents, null, $user, $couponCode, 'esim');

        return [
            'service' => 'esim',
            'selection' => ['esim_package_id' => (int) $package->getKey()],
            'organization_id' => null,
            'hotel_id' => null,
            'pricing' => $pricing,
            'snapshot' => [
                'package' => [
                    'id' => (int) $package->getKey(),
                    'name' => $package->name,
                    'country_code' => $package->country_code,
                    'data_mb' => $package->data_mb,
                    'validity_days' => $package->validity_days,
                ],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function price(
        int $subtotal,
        ?Organization $organization,
        ?User $user,
        ?string $couponCode,
        string $service,
        int $extraDiscount = 0,
    ): array {
        if ($subtotal < 0) {
            throw new BusinessRuleException('The price cannot be negative.');
        }

        $coupon = $this->coupon($couponCode, $organization, $user, $service, $subtotal);
        $couponDiscount = $coupon['discount_cents'];
        $discount = min($subtotal, $couponDiscount + $extraDiscount);
        $taxable = $subtotal - $discount;
        $taxes = Money::bp($taxable, (int) config('traway.booking.tax_rate_bp', 0));
        $fees = Money::bp($taxable, (int) config('traway.booking.service_fee_bp', 0));
        $total = $taxable + $taxes + $fees;

        [$rateBp, $commission, $partnerNet] = $this->commission($organization, $total);

        return [
            'subtotal_cents' => $subtotal,
            'discount_cents' => $discount,
            'coupon_discount_cents' => $couponDiscount,
            'extra_discount_cents' => $extraDiscount,
            'taxes_cents' => $taxes,
            'fees_cents' => $fees,
            'total_cents' => $total,
            'currency' => 'USD',
            'coupon_id' => $coupon['coupon_id'],
            'coupon_code' => $coupon['code'],
            'commission_rate_bp' => $rateBp,
            'commission_cents' => $commission,
            'partner_net_cents' => $partnerNet,
        ];
    }

    /**
     * @return array{coupon_id:?int,code:?string,discount_cents:int}
     */
    private function coupon(
        ?string $code,
        ?Organization $organization,
        ?User $user,
        string $service,
        int $subtotal,
    ): array {
        $code = $code === null ? null : strtoupper(trim($code));

        if ($code === null || $code === '') {
            return ['coupon_id' => null, 'code' => null, 'discount_cents' => 0];
        }

        $coupon = Coupon::query()
            ->where('code', $code)
            ->where('is_active', true)
            ->where(fn ($query) => $query
                ->whereNull('organization_id')
                ->orWhere('organization_id', $organization?->getKey()))
            ->first();

        if ($coupon === null || ! $coupon->isWithinWindow() || ! $coupon->hasRemainingUsage()
            || ! $coupon->appliesToService($service)) {
            throw new BusinessRuleException('This coupon is not valid for this booking.');
        }

        if ($user !== null && $coupon->max_uses_per_customer !== null) {
            $used = CouponRedemption::query()
                ->where('coupon_id', $coupon->getKey())
                ->where('user_id', $user->getKey())
                ->whereNull('released_at')
                ->count();

            if ($used >= (int) $coupon->max_uses_per_customer) {
                throw new BusinessRuleException('You have already used this coupon the maximum number of times.');
            }
        }

        $discount = $coupon->discount_type === Coupon::TYPE_PERCENTAGE
            ? Money::bp($subtotal, (int) $coupon->discount_value)
            : (int) $coupon->discount_value;

        return [
            'coupon_id' => (int) $coupon->getKey(),
            'code' => $coupon->code,
            'discount_cents' => min($subtotal, max(0, $discount)),
        ];
    }

    /**
     * @return array{0:int,1:int,2:int}
     */
    private function commission(?Organization $organization, int $total): array
    {
        if ($organization === null) {
            return [0, 0, $total];
        }

        $rateBp = (int) $organization->commission_rate_bp;

        if ($rateBp === 0) {
            $key = 'commission.default.'.$organization->type;
            $rateBp = (int) PlatformSetting::getValue($key, 0);
        }

        $commission = Money::bp($total, max(0, min(10000, $rateBp)));

        return [$rateBp, $commission, $total - $commission];
    }
}
