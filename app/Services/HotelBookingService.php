<?php

namespace App\Services;

use App\Enums\HotelBookingStatus;
use App\Enums\RoomStatus;
use App\Models\HotelBooking;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\User;
use Carbon\Carbon;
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
            ->with(['roomType:id,name,name_ar,name_en', 'room:id,number'])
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
            $roomType = RoomType::query()
                ->whereKey($data['room_type_id'])
                ->where('partner_id', $user->partner_id)
                ->lockForUpdate()
                ->firstOrFail();

            $checkIn = Carbon::parse($data['check_in'])->startOfDay();
            $checkOut = Carbon::parse($data['check_out'])->startOfDay();

            if ($checkOut->lessThanOrEqualTo($checkIn)) {
                throw ValidationException::withMessages([
                    'check_out' => [__('messages.invalid_date_range')],
                ]);
            }

            $adults = (int) $data['adults'];
            $children = (int) ($data['children'] ?? 0);

            if ($adults > $roomType->max_adults) {
                throw ValidationException::withMessages([
                    'adults' => [__('messages.room_capacity_exceeded')],
                ]);
            }

            if ($children > $roomType->max_children) {
                throw ValidationException::withMessages([
                    'children' => [__('messages.room_capacity_exceeded')],
                ]);
            }

            $this->rateService->assertAvailable($roomType, $checkIn, $checkOut);

            $nights = $checkIn->diffInDays($checkOut);
            $total = 0;

            for ($date = $checkIn->copy(); $date->lessThan($checkOut); $date->addDay()) {
                $total += $roomType->priceForDate($date->toDateString());
            }

            $booking = HotelBooking::create([
                'reference' => HotelBooking::generateReference(),
                'partner_id' => $user->partner_id,
                'room_type_id' => $roomType->id,
                'guest_name' => $data['guest_name'],
                'guest_phone' => $data['guest_phone'] ?? null,
                'adults' => $adults,
                'children' => $children,
                'check_in' => $checkIn,
                'check_out' => $checkOut,
                'nights' => $nights,
                'total_amount' => round($total, 2),
                'source' => $data['source'] ?? 'traway',
                'status' => HotelBookingStatus::Pending,
                'arrival_time' => $data['arrival_time'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]);

            $this->activityLogger->log(
                $user,
                'hotel_bookings',
                'created',
                "أضاف حجز «{$booking->reference}» لـ {$booking->guest_name}",
                $booking
            );

            return $booking->load(['roomType', 'room']);
        });
    }

    /**
     * تأكيد الحجز بعد إعادة التحقق من المخزون لكل ليلة.
     */
    public function confirm(User $user, HotelBooking $booking): HotelBooking
    {
        return DB::transaction(function () use ($user, $booking) {
            $roomType = RoomType::query()
                ->whereKey($booking->room_type_id)
                ->where('partner_id', $user->partner_id)
                ->lockForUpdate()
                ->firstOrFail();

            $lockedBooking = $this->lockBookingForPartner($user, $booking);

            if ((int) $lockedBooking->room_type_id !== (int) $roomType->id) {
                abort(409, 'Booking room type changed.');
            }

            $this->assertBookingStatus($lockedBooking, [HotelBookingStatus::Pending]);

            $this->rateService->assertAvailable(
                $roomType,
                Carbon::parse($lockedBooking->check_in)->startOfDay(),
                Carbon::parse($lockedBooking->check_out)->startOfDay()
            );

            $this->changeStatus($user, $lockedBooking, HotelBookingStatus::Confirmed);

            return $lockedBooking->fresh(['roomType', 'room']);
        });
    }

    /**
     * تخصيص غرفة فعلية متاحة قبل تغيير الحالة إلى checked_in.
     */
    public function checkIn(User $user, HotelBooking $booking, ?int $roomId = null): HotelBooking
    {
        return DB::transaction(function () use ($user, $booking, $roomId) {
            // Keep lock order consistent: room type first, then booking.
            $roomType = RoomType::query()
                ->whereKey($booking->room_type_id)
                ->where('partner_id', $user->partner_id)
                ->lockForUpdate()
                ->firstOrFail();

            $lockedBooking = $this->lockBookingForPartner($user, $booking);

            if ((int) $lockedBooking->room_type_id !== (int) $roomType->id) {
                abort(409, 'Booking room type changed.');
            }

            $this->assertBookingStatus($lockedBooking, [HotelBookingStatus::Confirmed]);

            $conflictingRoomIds = HotelBooking::query()
                ->select('room_id')
                ->whereNotNull('room_id')
                ->where('room_type_id', $lockedBooking->room_type_id)
                ->where('id', '!=', $lockedBooking->id)
                ->whereIn('status', [
                    HotelBookingStatus::Confirmed->value,
                    HotelBookingStatus::CheckedIn->value,
                ])
                ->where('check_in', '<', $lockedBooking->check_out)
                ->where('check_out', '>', $lockedBooking->check_in);

            $roomQuery = Room::query()
                ->where('room_type_id', $lockedBooking->room_type_id)
                ->where('status', RoomStatus::Active->value)
                ->whereNotIn('id', $conflictingRoomIds)
                ->lockForUpdate();

            if ($roomId !== null) {
                $roomQuery->whereKey($roomId);
            }

            $room = $roomQuery->first();

            if (! $room) {
                throw ValidationException::withMessages([
                    'room_id' => ['لا توجد غرفة فعلية متاحة لهذه الفترة، أو أن الغرفة المحددة غير صالحة أو محجوزة.'],
                ]);
            }

            $lockedBooking->update([
                'room_id' => $room->id,
                'status' => HotelBookingStatus::CheckedIn,
            ]);

            $this->activityLogger->log(
                $user,
                'hotel_bookings',
                HotelBookingStatus::CheckedIn->value,
                "تم تسجيل وصول حجز «{$lockedBooking->reference}» وتخصيص غرفة {$room->number}",
                $lockedBooking
            );

            return $lockedBooking->fresh(['roomType', 'room']);
        });
    }

    public function checkOut(User $user, HotelBooking $booking): HotelBooking
    {
        return DB::transaction(function () use ($user, $booking) {
            $lockedBooking = $this->lockBookingForPartner($user, $booking);

            $this->assertBookingStatus($lockedBooking, [HotelBookingStatus::CheckedIn]);

            $this->changeStatus($user, $lockedBooking, HotelBookingStatus::CheckedOut);

            return $lockedBooking->fresh(['roomType', 'room']);
        });
    }

    public function cancel(User $user, HotelBooking $booking): HotelBooking
    {
        return DB::transaction(function () use ($user, $booking) {
            $lockedBooking = $this->lockBookingForPartner($user, $booking);

            $this->assertBookingStatus($lockedBooking, [
                HotelBookingStatus::Pending,
                HotelBookingStatus::Confirmed,
            ]);

            $this->changeStatus($user, $lockedBooking, HotelBookingStatus::Cancelled);

            return $lockedBooking->fresh(['roomType', 'room']);
        });
    }
  public function verifyQr(User $user, string $token): HotelBooking
{
    $booking = HotelBooking::query()
        ->where('partner_id', $user->partner_id)
        ->where('qr_token_hash', hash('sha256', $token))
        ->with(['roomType', 'room'])
        ->first();

    if (! $booking) {
        abort(404, 'QR code غير صالح أو لا يخص هذا الفندق.');
    }

    return $booking;
}

    private function lockBookingForPartner(User $user, HotelBooking $booking): HotelBooking
    {
        $lockedBooking = HotelBooking::query()
            ->whereKey($booking->id)
            ->lockForUpdate()
            ->firstOrFail();

        if ($lockedBooking->partner_id !== $user->partner_id) {
            abort(403);
        }

        return $lockedBooking;
    }

    private function assertBookingStatus(HotelBooking $booking, array $allowed): void
    {
        $current = $booking->status instanceof HotelBookingStatus
            ? $booking->status
            : HotelBookingStatus::from((string) $booking->status);

        if (! in_array($current, $allowed, true)) {
            throw ValidationException::withMessages([
                'status' => [__('messages.invalid_booking_status')],
            ]);
        }
    }

    private function changeStatus(
        User $user,
        HotelBooking $booking,
        HotelBookingStatus $to
    ): void {
        $booking->update(['status' => $to]);

        $this->activityLogger->log(
            $user,
            'hotel_bookings',
            $to->value,
            "غيّر حالة حجز «{$booking->reference}» إلى {$to->label()}",
            $booking
        );
    }
}
