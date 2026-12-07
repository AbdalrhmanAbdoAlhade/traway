<?php

namespace App\Services;

use App\Enums\RoomRateStatus;
use App\Models\HotelBooking;
use App\Models\RoomRate;
use App\Models\RoomType;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RoomRateService
{
    public function __construct(
        private readonly ActivityLogger $activityLogger,
    ) {}

    /**
     * تقويم الأسعار — نفس خلايا الشاشة:
     * [date, weekday, price, status, available, occupied, is_full]
     */
    public function calendar(User $user, RoomType $roomType, Carbon $from, int $days): array
    {
        $this->ensureSamePartner($user, $roomType);

        $rates = $roomType->rates()
            ->whereBetween('date', [$from, $from->copy()->addDays($days - 1)])
            ->get()
            ->keyBy(fn ($r) => $r->date->toDateString());

        $to = $from->copy()->addDays($days - 1);

        // الإشغال لكل ليلة (confirmed + checked_in)
        $occupancy = HotelBooking::query()
            ->where('room_type_id', $roomType->id)
            ->where('check_in', '<=', $to->toDateString())
            ->where('check_out', '>', $from->toDateString())
            ->whereIn('status', [
                \App\Enums\HotelBookingStatus::Confirmed->value,
                \App\Enums\HotelBookingStatus::CheckedIn->value,
            ])
            ->get()
            ->reduce(function ($carry, $booking) use ($from, $days) {
                for ($i = 0; $i < $days; $i++) {
                    $date = $from->copy()->addDays($i)->toDateString();
                    if ($booking->overlapsDate($date)) {
                        $carry[$date] = ($carry[$date] ?? 0) + 1;
                    }
                }

                return $carry;
            }, []);

        $out = [];
        for ($i = 0; $i < $days; $i++) {
            $date = $from->copy()->addDays($i);
            $key = $date->toDateString();
            $rate = $rates->get($key);
            $status = $rate?->status ?? RoomRateStatus::Available;
            $occupied = $occupancy[$key] ?? 0;
            $available = $status === RoomRateStatus::Closed ? 0 : max(0, $roomType->total_rooms - $occupied);

            $out[] = [
                'date' => $key,
                'weekday' => $date->locale('ar')->dayName,
                'day' => (int) $date->format('j'),
                'month' => $date->locale('ar')->monthName,
                'price' => (float) ($rate?->price ?? $roomType->base_price),
                'status' => $status->value,
                'occupied' => $occupied,
                'available' => $available,
                'is_full' => $available === 0 && $status !== RoomRateStatus::Closed,
            ];
        }

        return $out;
    }

    /**
     * شريط الأدوات: +$10 / -$10 / قفل البيع / فتح البيع / عطلة / سعر ثابت
     * على مجموعة أيام محددة (تم تحديد 2 يوم).
     */
    public function bulkApply(User $user, RoomType $roomType, array $data): array
    {
        return DB::transaction(function () use ($user, $roomType, $data) {
            $lockedRoomType = RoomType::query()
                ->whereKey($roomType->id)
                ->where('partner_id', $user->partner_id)
                ->lockForUpdate()
                ->firstOrFail();

            $action = $data['action'];
            $value = (float) ($data['value'] ?? 10);

            foreach ($data['dates'] as $date) {
                $rate = RoomRate::query()->firstOrNew([
                    'room_type_id' => $lockedRoomType->id,
                    'date' => $date,
                ]);

                $currentPrice = (float) ($rate->price ?? $lockedRoomType->base_price);

                $rate->price = match ($action) {
                    'increase' => round($currentPrice + $value, 2),
                    'decrease' => max(1, round($currentPrice - $value, 2)),
                    'set_price' => max(1, $value),
                    default => $currentPrice,
                };

                $rate->status = match ($action) {
                    'close' => RoomRateStatus::Closed,
                    'open' => RoomRateStatus::Available,
                    'holiday' => RoomRateStatus::Holiday,
                    default => $rate->status ?? RoomRateStatus::Available,
                };

                $rate->save();
            }

            $this->activityLogger->log(
                $user,
                'rooms',
                'rates_updated',
                "حدّث أسعار «{$lockedRoomType->name}» لعدد " . count($data['dates']) . ' يوم'
            );

            return ['updated' => count($data['dates'])];
        });
    }

    /** فحص التوفر قبل إنشاء حجز — كل ليلة على حدة */
    public function assertAvailable(RoomType $roomType, Carbon $checkIn, Carbon $checkOut): void
    {
        for ($d = $checkIn->copy(); $d->lessThan($checkOut); $d->addDay()) {
            $date = $d->toDateString();

            $rate = $roomType->rates()->whereDate('date', $date)->first();

            if ($rate?->isClosed()) {
                throw ValidationException::withMessages(['check_in' => "البيع مقفول في {$date}."]);
            }

            $occupied = HotelBooking::query()
                ->where('room_type_id', $roomType->id)
                ->stayingOn($date)
                ->count();

            if ($occupied >= $roomType->total_rooms) {
                throw ValidationException::withMessages(['check_in' => "لا توجد غرف متاحة في {$date}."]);
            }
        }
    }

    private function ensureSamePartner(User $user, RoomType $roomType): void
    {
        if ($roomType->partner_id !== $user->partner_id) {
            abort(403);
        }
    }
}
