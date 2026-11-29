<?php

namespace App\Services\Hotel;

use App\Models\Booking;
use App\Models\Hotel;
use App\Models\HotelBooking;
use App\Models\Membership;
use App\Models\Organization;
use App\Models\RoomRate;
use App\Models\RoomType;
use App\Services\Authorization\AuthorizationService;
use App\Support\Text;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Hotel overview (D-05.1): KPIs for one night, availability by room type,
 * 14-night occupancy/revenue series and the arrivals list.
 */
class HotelReportService
{
    private const SERIES_DAYS = 14;

    private const ARRIVALS_LIMIT = 20;

    public function __construct(private readonly AuthorizationService $authz) {}

    /**
     * @return array<string, mixed>
     */
    public function overview(Organization $organization, Membership $actor, ?int $hotelId, CarbonImmutable $date): array
    {
        $hotelIds = $this->authz->restrictToHotels(
            Hotel::query()
                ->forOrganization($organization)
                ->when($hotelId, fn ($query) => $query->where('id', $hotelId)),
            $actor,
            'id'
        )->pluck('id')->map(fn ($id) => (int) $id)->all();

        $to = $date->addDays(self::SERIES_DAYS - 1);

        if ($hotelIds === []) {
            return $this->empty($date, $to);
        }

        $totalUnits = (int) RoomType::query()
            ->whereIn('hotel_id', $hotelIds)
            ->where('is_active', true)
            ->sum('total_units');

        $series = $this->series($organization, $hotelIds, $date, $to, $totalUnits);

        $arrivals = Booking::query()
            ->forOrganization($organization)
            ->where('service', Booking::SERVICE_HOTEL)
            ->where('status', Booking::STATUS_CONFIRMED)
            ->whereIn('hotel_id', $hotelIds)
            ->whereHas('hotel', fn ($h) => $h->where('check_in', $date->toDateString()));

        $arrivalsCount = (clone $arrivals)->count();

        $arrivalRows = $arrivals->with('hotel.roomType')
            ->orderBy('id')
            ->limit(self::ARRIVALS_LIMIT)
            ->get()
            ->map(fn (Booking $booking) => [
                'booking_id' => $booking->id,
                'reference' => $booking->reference,
                'guest_name' => $booking->hotel?->guest_name,
                'room_type' => $booking->hotel?->roomType?->name,
                'nights' => $booking->hotel?->nights,
                'rooms' => $booking->hotel?->rooms,
                'checked_in_at' => $booking->hotel?->checked_in_at?->toISOString(),
            ])->all();

        $first = $series[0];

        return [
            'date' => $date->toDateString(),
            'hotel_ids' => $hotelIds,
            'kpis' => [
                'total_units' => $totalUnits,
                'occupied_rooms' => $first['occupied_rooms'],
                'occupancy_pct' => $first['occupancy_pct'],
                'nightly_revenue_cents' => $first['revenue_cents'],
                'adr_cents' => $first['adr_cents'],
                'arrivals_today' => $arrivalsCount,
            ],
            'availability' => $this->availability($hotelIds, $date),
            'occupancy_series' => $series,
            'arrivals' => $arrivalRows,
        ];
    }

    /**
     * Period report used by D28/D34: 7 days, current month or current year,
     * with the previous equal-length period as the comparison baseline.
     *
     * @return array<string, mixed>
     */
    public function summary(Organization $organization, Membership $actor, ?int $hotelId, string $period): array
    {
        $today = CarbonImmutable::today();

        [$from, $to] = match ($period) {
            '7d' => [$today->subDays(6), $today],
            'year' => [$today->startOfYear(), $today],
            default => [$today->startOfMonth(), $today],
        };

        $days = (int) $from->diffInDays($to) + 1;
        $previousTo = $from->subDay();
        $previousFrom = $previousTo->subDays($days - 1);

        $hotelIds = $this->authz->restrictToHotels(
            Hotel::query()
                ->forOrganization($organization)
                ->when($hotelId, fn ($query) => $query->where('id', $hotelId)),
            $actor,
            'id'
        )->pluck('id')->map(fn ($id) => (int) $id)->all();

        if ($hotelIds === []) {
            return $this->emptySummary($from, $to, $previousFrom, $previousTo, $period);
        }

        $unitsByType = RoomType::query()
            ->whereIn('hotel_id', $hotelIds)
            ->where('is_active', true)
            ->get()
            ->mapWithKeys(fn (RoomType $type) => [(int) $type->id => (int) $type->total_units]);

        $totalUnits = (int) $unitsByType->sum();
        $current = $this->stayMetrics($organization, $hotelIds, $from, $to, $totalUnits, $unitsByType);
        $previous = $this->stayMetrics($organization, $hotelIds, $previousFrom, $previousTo, $totalUnits, $unitsByType);

        return [
            'period' => $period,
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'previous_from' => $previousFrom->toDateString(),
            'previous_to' => $previousTo->toDateString(),
            'currency' => 'USD',
            'kpis' => [
                'revenue' => $this->kpi($current['revenue_cents'], $previous['revenue_cents']),
                'occupancy' => $this->kpi($current['occupancy_pct'], $previous['occupancy_pct'], true),
                'adr' => $this->kpi($current['adr_cents'], $previous['adr_cents']),
                'cancellation_rate' => $this->kpi($current['cancellation_rate'], $previous['cancellation_rate'], true),
            ],
            'revenue_series' => $current['series'],
            'guest_sources' => $current['guest_sources'],
            'room_types' => $current['room_types'],
            'arrivals' => $this->arrivals($organization, $hotelIds, $today),
        ];
    }

    /**
     * @param  array<int, int>  $hotelIds
     * @param  Collection<int, int>  $unitsByType
     * @return array<string, mixed>
     */
    private function stayMetrics(
        Organization $organization,
        array $hotelIds,
        CarbonImmutable $from,
        CarbonImmutable $to,
        int $totalUnits,
        $unitsByType,
    ): array {
        $days = (int) $from->diffInDays($to) + 1;
        $stays = DB::table('hotel_bookings as hb')
            ->join('bookings as b', 'b.id', '=', 'hb.booking_id')
            ->leftJoin('users as u', 'u.id', '=', 'b.user_id')
            ->where('b.organization_id', $organization->getKey())
            ->whereIn('hb.hotel_id', $hotelIds)
            ->whereIn('b.status', [Booking::STATUS_CONFIRMED, Booking::STATUS_COMPLETED, Booking::STATUS_CANCELLED, Booking::STATUS_REFUNDED])
            ->where('hb.check_in', '<=', $to->toDateString())
            ->where('hb.check_out', '>', $from->toDateString())
            ->get([
                'hb.room_type_id', 'hb.check_in', 'hb.check_out', 'hb.nights', 'hb.rooms',
                'hb.guest_country', 'b.status', 'b.subtotal_cents', 'u.nationality',
            ]);

        $revenue = 0;
        $occupiedRoomNights = 0;
        $cancelled = 0;
        $totalStays = 0;
        $roomTypeStats = [];
        $sources = [];
        $buckets = $this->emptyBuckets($from, $to);

        foreach ($stays as $stay) {
            $totalStays++;

            if (in_array($stay->status, [Booking::STATUS_CANCELLED, Booking::STATUS_REFUNDED], true)) {
                $cancelled++;

                continue;
            }

            $start = CarbonImmutable::parse($stay->check_in);
            $end = CarbonImmutable::parse($stay->check_out)->subDay();
            $stayNights = max(1, (int) $stay->nights);
            $perNightRevenue = intdiv((int) $stay->subtotal_cents, $stayNights);

            if ($start->lt($from)) {
                $start = $from;
            }

            if ($end->gt($to)) {
                $end = $to;
            }

            for ($day = $start; $day->lte($end); $day = $day->addDay()) {
                $key = $day->toDateString();
                $bucket = $this->bucketFor($day, $from, $to);
                $rooms = (int) $stay->rooms;
                $revenue += $perNightRevenue;
                $occupiedRoomNights += $rooms;
                $buckets[$bucket]['revenue_cents'] += $perNightRevenue;

                $roomTypeId = (int) $stay->room_type_id;
                $roomTypeStats[$roomTypeId] ??= ['booked_nights' => 0, 'revenue_cents' => 0];
                $roomTypeStats[$roomTypeId]['booked_nights'] += $rooms;
                $roomTypeStats[$roomTypeId]['revenue_cents'] += $perNightRevenue;

                $source = strtoupper((string) ($stay->guest_country ?: $stay->nationality ?: 'UNKNOWN'));
                $sources[$source] = ($sources[$source] ?? 0) + 1;
            }
        }

        $totalRoomNights = $totalUnits * $days;
        $roomTypes = [];

        foreach ($roomTypeStats as $roomTypeId => $stats) {
            $units = (int) ($unitsByType[$roomTypeId] ?? 0);
            $available = $units * $days;
            $roomTypes[] = [
                'room_type_id' => $roomTypeId,
                'name' => Text::label(RoomType::query()->whereKey($roomTypeId)->first()?->name),
                'booked_nights' => $stats['booked_nights'],
                'occupancy_pct' => $available > 0 ? round($stats['booked_nights'] / $available * 100, 1) : 0.0,
                'adr_cents' => $stats['booked_nights'] > 0 ? intdiv($stats['revenue_cents'], $stats['booked_nights']) : 0,
                'revenue_cents' => $stats['revenue_cents'],
            ];
        }

        $sourcesTotal = array_sum($sources);

        return [
            'revenue_cents' => $revenue,
            'occupancy_pct' => $totalRoomNights > 0 ? round($occupiedRoomNights / $totalRoomNights * 100, 1) : 0.0,
            'adr_cents' => $occupiedRoomNights > 0 ? intdiv($revenue, $occupiedRoomNights) : 0,
            'cancellation_rate' => $totalStays > 0 ? round($cancelled / $totalStays * 100, 1) : 0.0,
            'series' => array_values($buckets),
            'guest_sources' => collect($sources)->map(fn ($count, $country) => [
                'country_code' => $country === 'UNKNOWN' ? null : $country,
                'count' => $count,
                'share_pct' => $sourcesTotal > 0 ? round($count / $sourcesTotal * 100, 1) : 0.0,
            ])->values()->all(),
            'room_types' => $roomTypes,
        ];
    }

    /**
     * @return array<string, array{label:string,revenue_cents:int}>
     */
    private function emptyBuckets(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $buckets = [];

        for ($day = $from; $day->lte($to); $day = $day->addDay()) {
            $key = $this->bucketFor($day, $from, $to);
            $label = match (true) {
                (int) $from->diffInDays($to) <= 10 => $day->format('D'),
                $from->month === $to->month => 'W'.(int) ceil($day->day / 7),
                default => $day->format('M'),
            };
            $buckets[$key] = ['label' => $label, 'revenue_cents' => 0];
        }

        return $buckets;
    }

    private function bucketFor(CarbonImmutable $day, CarbonImmutable $from, CarbonImmutable $to): string
    {
        return match (true) {
            (int) $from->diffInDays($to) <= 10 => $day->toDateString(),
            $from->month === $to->month => $day->format('Y-m').'-W'.(int) ceil($day->day / 7),
            default => $day->format('Y-m'),
        };
    }

    /**
     * @param  array<int, int>  $hotelIds
     * @return array<int, array<string, mixed>>
     */
    private function arrivals(Organization $organization, array $hotelIds, CarbonImmutable $date): array
    {
        return HotelBooking::query()
            ->with(['booking:id,reference,status,user_id', 'booking.user:id,name', 'roomType:id,name'])
            ->whereIn('hotel_id', $hotelIds)
            ->where('check_in', $date->toDateString())
            ->whereHas('booking', fn ($query) => $query
                ->where('organization_id', $organization->getKey())
                ->where('status', Booking::STATUS_CONFIRMED))
            ->orderBy('expected_arrival_time')
            ->limit(100)
            ->get()
            ->map(fn (HotelBooking $stay) => [
                'booking_id' => $stay->booking_id,
                'reference' => $stay->booking?->reference,
                'guest_name' => $stay->guest_name,
                'guest_country' => $stay->guest_country,
                'room_type' => $stay->roomType?->name,
                'nights' => $stay->nights,
                'rooms' => $stay->rooms,
                'source' => $stay->source ?? 'Traway',
                'expected_arrival_time' => $stay->expected_arrival_time,
                'status' => $stay->arrival_status ?? 'expected',
                'checked_in_at' => $stay->checked_in_at?->toISOString(),
            ])->all();
    }

    /**
     * @return array{value:mixed,previous:mixed,delta_pct:?float}
     */
    private function kpi(int|float $current, int|float $previous, bool $percentage = false): array
    {
        return [
            'value' => $percentage ? round((float) $current, 1) : (int) $current,
            'previous' => $percentage ? round((float) $previous, 1) : (int) $previous,
            'delta_pct' => $previous == 0 ? null : round((($current - $previous) / abs($previous)) * 100, 1),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function emptySummary(CarbonImmutable $from, CarbonImmutable $to, CarbonImmutable $previousFrom, CarbonImmutable $previousTo, string $period): array
    {
        return [
            'period' => $period,
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'previous_from' => $previousFrom->toDateString(),
            'previous_to' => $previousTo->toDateString(),
            'currency' => 'USD',
            'kpis' => [
                'revenue' => $this->kpi(0, 0),
                'occupancy' => $this->kpi(0, 0, true),
                'adr' => $this->kpi(0, 0),
                'cancellation_rate' => $this->kpi(0, 0, true),
            ],
            'revenue_series' => [],
            'guest_sources' => [],
            'room_types' => [],
            'arrivals' => [],
        ];
    }

    /**
     * @param  array<int, int>  $hotelIds
     * @return array<int, array<string, mixed>>
     */
    private function series(Organization $organization, array $hotelIds, CarbonImmutable $from, CarbonImmutable $to, int $totalUnits): array
    {
        $stays = DB::table('hotel_bookings as hb')
            ->join('bookings as b', 'b.id', '=', 'hb.booking_id')
            ->where('b.organization_id', $organization->getKey())
            ->whereIn('hb.hotel_id', $hotelIds)
            ->whereIn('b.status', [Booking::STATUS_CONFIRMED, Booking::STATUS_COMPLETED])
            ->where('hb.check_in', '<=', $to->toDateString())
            ->where('hb.check_out', '>', $from->toDateString())
            ->get(['hb.check_in', 'hb.check_out', 'hb.nights', 'hb.rooms', 'b.subtotal_cents']);

        $occupied = [];
        $revenue = [];

        foreach ($stays as $stay) {
            $start = CarbonImmutable::parse($stay->check_in);
            $end = CarbonImmutable::parse($stay->check_out)->subDay();
            $perNight = intdiv((int) $stay->subtotal_cents, max(1, (int) $stay->nights));

            if ($start->lt($from)) {
                $start = $from;
            }

            if ($end->gt($to)) {
                $end = $to;
            }

            for ($day = $start; $day->lte($end); $day = $day->addDay()) {
                $key = $day->toDateString();
                $occupied[$key] = ($occupied[$key] ?? 0) + (int) $stay->rooms;
                $revenue[$key] = ($revenue[$key] ?? 0) + $perNight;
            }
        }

        $series = [];

        for ($day = $from; $day->lte($to); $day = $day->addDay()) {
            $key = $day->toDateString();
            $rooms = $occupied[$key] ?? 0;
            $sum = $revenue[$key] ?? 0;

            $series[] = [
                'date' => $key,
                'occupied_rooms' => $rooms,
                'occupancy_pct' => $totalUnits > 0 ? round($rooms / $totalUnits * 100, 1) : 0.0,
                'revenue_cents' => $sum,
                'adr_cents' => $rooms > 0 ? intdiv($sum, $rooms) : 0,
            ];
        }

        return $series;
    }

    /**
     * @param  array<int, int>  $hotelIds
     * @return array<int, array<string, mixed>>
     */
    private function availability(array $hotelIds, CarbonImmutable $date): array
    {
        $types = RoomType::query()
            ->whereIn('hotel_id', $hotelIds)
            ->where('is_active', true)
            ->orderBy('id')
            ->get();

        $rates = RoomRate::query()
            ->whereIn('room_type_id', $types->pluck('id'))
            ->where('date', $date->toDateString())
            ->get()
            ->keyBy('room_type_id');

        return $types->map(function (RoomType $type) use ($rates) {
            $rate = $rates->get($type->id);

            return [
                'room_type_id' => $type->id,
                'hotel_id' => $type->hotel_id,
                'name' => $type->name,
                'total_units' => (int) $type->total_units,
                'available_units' => (int) ($rate?->available_units ?? 0),
                'price_cents' => (int) ($rate?->price_cents ?? $type->base_price_cents),
                'is_stop_sell' => (bool) ($rate?->is_stop_sell ?? false),
            ];
        })->values()->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function empty(CarbonImmutable $date, CarbonImmutable $to): array
    {
        $series = [];

        for ($day = $date; $day->lte($to); $day = $day->addDay()) {
            $series[] = [
                'date' => $day->toDateString(),
                'occupied_rooms' => 0,
                'occupancy_pct' => 0.0,
                'revenue_cents' => 0,
                'adr_cents' => 0,
            ];
        }

        return [
            'date' => $date->toDateString(),
            'hotel_ids' => [],
            'kpis' => [
                'total_units' => 0,
                'occupied_rooms' => 0,
                'occupancy_pct' => 0.0,
                'nightly_revenue_cents' => 0,
                'adr_cents' => 0,
                'arrivals_today' => 0,
            ],
            'availability' => [],
            'occupancy_series' => $series,
            'arrivals' => [],
        ];
    }
}
