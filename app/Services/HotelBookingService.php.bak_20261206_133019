<?php

namespace App\Services;

use App\Enums\HotelBookingStatus;
use App\Models\HotelBooking;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;


class HotelBookingService
{
    public function __construct(
        private readonly ActivityLogger $activityLogger,
        private readonly RoomRateService $rateService,
    ) {
    }

    public function list(User $user, array $filters): LengthAwarePaginator
    {
        return HotelBooking::query()
            ->where('partner_id', $user->partner_id)
            ->with(['roomType:id,name', 'room:id,number'])
            ->when($filters['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->when($filters['source'] ?? null, fn ($q, $s) => $q->where('source', $s))
            ->when($filters['q'] ?? null, function ($q, $s) {
                $q->where(fn ($w) => $w->where('reference', 'like', "%{$s}%")
                    ->orWhere('guest_name', 'like', "%{$s}%"));
            })
            ->orderBy('check_in')
            ->paginate($filters['per_page'] ?? 15);
    }

    public function create(User $user, array $data): HotelBooking
    {
        return DB::transaction(function () use ($user, $data) {
            /** @var RoomType $roomType */
            $roomType = RoomType::query()
                ->whereKey($data['room_type_id'])
                ->where('partner_id', $user->partner_id)
                ->lockForUpdate()
                ->firstOrFail();

            $checkIn = Carbon::parse($data['check_in']);
            $checkOut = Carbon::parse($data['check_out']);

            if ($checkOut->lessThanOrEqualTo($checkIn)) {
                throw ValidationException::withMessages(['check_out' => __('messages.invalid_date_range')]);
            }

            $this->rateService->assertAvailable($roomType, $checkIn, $checkOut);

            $nights = $checkIn->diffInDays($checkOut);
            $total = 0;
            for ($d = $checkIn->copy(); $d->lessThan($checkOut); $d->addDay()) {
                $total += $roomType->priceForDate($d->toDateString());
            }

            $booking = HotelBooking::create([
                'reference' => HotelBooking::generateReference(),
                'partner_id' => $user->partner_id,
                'room_type_id' => $roomType->id,
                'guest_name' => $data['guest_name'],
                'guest_phone' => $data['guest_phone'] ?? null,
                'adults' => $data['adults'],
                'children' => $data['children'] ?? 0,
                'check_in' => $checkIn,
                'check_out' => $checkOut,
                'nights' => $nights,
                'total_amount' => $total,
                'source' => $data['source'] ?? 'traway',
                'status' => HotelBookingStatus::Pending,
                'arrival_time' => $data['arrival_time'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]);

            $this->activityLogger->log($user, 'hotel_bookings', 'created', "أضاف حجز «{$booking->reference}» لـ {$booking->guest_name}", $booking);

            return $booking->load(['roomType', 'room']);
        });
    }

    public function confirm(User $user, HotelBooking $booking): HotelBooking
    {
        $this->transition($user, $booking, [HotelBookingStatus::Pending], HotelBookingStatus::Confirmed);

        return $booking->fresh();
    }

    public function checkIn(User $user, HotelBooking $booking, ?int $roomId = null): HotelBooking
    {
        $this->transition($user, $booking, [HotelBookingStatus::Confirmed], HotelBookingStatus::CheckedIn);

        $room = $roomId
            ? Room::query()->where('room_type_id', $booking->room_type_id)->whereKey($roomId)->firstOrFail()
            : $this->firstFreeRoom($booking);

        $booking->update(['room_id' => $room?->id]);

        return $booking->fresh('room');
    }

    public function checkOut(User $user, HotelBooking $booking): HotelBooking
    {
        $this->transition($user, $booking, [HotelBookingStatus::CheckedIn], HotelBookingStatus::CheckedOut);

        return $booking->fresh();
    }

    public function cancel(User $user, HotelBooking $booking): HotelBooking
    {
        $this->transition($user, $booking, [HotelBookingStatus::Pending, HotelBookingStatus::Confirmed], HotelBookingStatus::Cancelled);

        return $booking->fresh();
    }

    private function transition(User $user, HotelBooking $booking, array $from, HotelBookingStatus $to): void
    {
        if ($booking->partner_id !== $user->partner_id) {
            abort(403);
        }

        if (! in_array($booking->status, $from, true)) {
            throw ValidationException::withMessages(['status' => __('messages.invalid_booking_status')]);
        }

        $booking->update(['status' => $to]);
        $this->activityLogger->log($user, 'hotel_bookings', $to->value, "غيّر حالة حجز «{$booking->reference}» إلى {$to->label()}", $booking);
    }

    private function firstFreeRoom(HotelBooking $booking): ?Room
    {
        $taken = HotelBooking::query()
            ->stayingOn(now()->toDateString())
            ->where('status', HotelBookingStatus::CheckedIn)
            ->pluck('room_id');

        return Room::query()
            ->where('room_type_id', $booking->room_type_id)
            ->where('status', 'active')
            ->whereNotIn('id', $taken)
            ->first();
    }
}
