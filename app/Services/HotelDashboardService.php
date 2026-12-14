<?php

namespace App\Services;

use App\Enums\BookingSource;
use App\Enums\HotelBookingStatus;
use App\Models\HotelBooking;
use App\Models\RoomType;
use App\Models\User;
use Illuminate\Support\Carbon;

class HotelDashboardService
{
    public function stats(User $user): array
    {
        $partnerId = $user->partner_id;
        $today = now()->toDateString();

        $totalRooms = (int) RoomType::query()->where('partner_id', $partnerId)->where('is_published', true)->sum('total_rooms');
        $occupiedTonight = HotelBooking::query()->where('partner_id', $partnerId)->stayingOn($today)->count();

        $monthRevenue = $this->revenueBetween($partnerId, now()->startOfMonth(), now()->endOfMonth());
        $prevRevenue = $this->revenueBetween($partnerId, now()->subMonthNoOverflow()->startOfMonth(), now()->subMonthNoOverflow()->endOfMonth());

        $nightsSold = (int) HotelBooking::query()
            ->where('partner_id', $partnerId)
            ->whereIn('status', [HotelBookingStatus::Confirmed, HotelBookingStatus::CheckedIn, HotelBookingStatus::CheckedOut])
            ->whereBetween('check_in', [now()->startOfMonth(), now()->endOfMonth()])
            ->sum('nights');

        $arrivalsToday = HotelBooking::query()
            ->where('partner_id', $partnerId)
            ->whereDate('check_in', $today)
            ->whereIn('status', [HotelBookingStatus::Pending, HotelBookingStatus::Confirmed])
            ->count();

        $prevArrivals = HotelBooking::query()
            ->where('partner_id', $partnerId)
            ->whereDate('check_in', now()->subMonthNoOverflow())
            ->count();

        return [
            'occupancy_tonight' => [
                'value' => $totalRooms > 0 ? (int) round($occupiedTonight / $totalRooms * 100) : 0,
                'change' => null, // يحتاج إشغال الشهر الماضي — يتقارن في التقارير
            ],
            'arrivals_today' => ['value' => $arrivalsToday, 'change' => $this->delta($arrivalsToday, $prevArrivals)],
            'monthly_revenue' => ['value' => $monthRevenue, 'change' => $this->delta($monthRevenue, $prevRevenue)],
            'avg_nightly_rate' => [
                'value' => $nightsSold > 0 ? round($monthRevenue / $nightsSold, 2) : 0,
                'change' => null,
            ],
        ];
    }

    /** الإشغال المتوقع 14 يوم — الرسم البياني + نسبة مساهمة Traway */
    public function expectedOccupancy(User $user, int $days = 14): array
    {
        $partnerId = $user->partner_id;
        $totalRooms = (int) RoomType::query()->where('partner_id', $partnerId)->where('is_published', true)->sum('total_rooms');

        $out = [];
        for ($i = 0; $i < $days; $i++) {
            $date = now()->startOfDay()->addDays($i);
            $key = $date->toDateString();

            $bookings = HotelBooking::query()->where('partner_id', $partnerId)->stayingOn($key)->get();
            $traway = $bookings->where('source', BookingSource::Traway)->count();

            $out[] = [
                'date' => $key,
                'day' => (int) $date->format('j'),
                'month' => $date->locale('ar')->monthName,
                'occupancy' => $totalRooms > 0 ? (int) round($bookings->count() / $totalRooms * 100) : 0,
                'traway_share' => $bookings->count() > 0 ? (int) round($traway / $bookings->count() * 100) : 0,
            ];
        }

        return $out;
    }

    /** المتاح الليلة — لكل نوع غرفة منشور */
    public function availableTonight(User $user): array
    {
        $today = now()->toDateString();

        return RoomType::query()
            ->where('partner_id', $user->partner_id)
            ->where('is_published', true)
            ->get()
            ->map(function (RoomType $type) use ($today) {
                $occupied = HotelBooking::query()
                    ->where('room_type_id', $type->id)
                    ->stayingOn($today)
                    ->count();

                return [
                    'room_type_id' => $type->id,
                    'name' => $type->name,
                    'image' => $type->image_path,
                    'available' => max(0, $type->total_rooms - $occupied),
                    'total' => $type->total_rooms,
                    'price' => $type->priceForDate($today),
                ];
            })
            ->all();
    }

    /** وصول اليوم — الجدول: الضيف / الغرفة / الليالي / المصدر / الحالة */
    public function arrivals(User $user): array
    {
        return HotelBooking::query()
            ->where('partner_id', $user->partner_id)
            ->whereDate('check_in', now()->toDateString())
            ->with(['roomType:id,name,name_ar,name_en', 'room:id,number'])
            ->orderByRaw("FIELD(status, 'checked_in','confirmed','pending')")
            ->get()
            ->map(fn (HotelBooking $b) => [
                'id' => $b->id,
                'reference' => $b->reference,
                'guest' => [
                    'name' => $b->guest_name,
                    'adults' => $b->adults,
                    'children' => $b->children,
                ],
                'room' => $b->room?->number ?? $b->roomType?->name,
                'nights' => $b->nights,
                'source' => $b->source->label(),
                'status' => $b->status->value,
                'status_label' => $b->status === HotelBookingStatus::CheckedIn
                    ? 'وصل'
                    : ($b->arrival_time ? 'متوقع ' . $b->arrival_time : $b->status->label()),
            ])
            ->all();
    }

    private function revenueBetween(int $partnerId, Carbon $from, Carbon $to): float
    {
        return (float) HotelBooking::query()
            ->where('partner_id', $partnerId)
            ->whereBetween('check_in', [$from, $to])
            ->whereIn('status', [HotelBookingStatus::Confirmed, HotelBookingStatus::CheckedIn, HotelBookingStatus::CheckedOut])
            ->sum('total_amount');
    }

    private function delta(float|int $now, float|int $prev): ?float
    {
        return $prev > 0 ? round(($now - $prev) / $prev * 100, 1) : null;
    }
}
