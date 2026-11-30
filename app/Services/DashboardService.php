<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\TripStatus;
use App\Enums\VisaDocumentStatus;
use App\Enums\VisaRequestStatus;
use App\Models\Activity;
use App\Models\Booking;
use App\Models\Trip;
use App\Models\User;
use App\Models\VisaDocument;
use App\Models\VisaRequest;
use Illuminate\Support\Carbon;

class DashboardService
{
    public function stats(User $user): array
    {
        $partnerId = $user->partner_id;
        $startOfMonth = now()->startOfMonth();
        $startOfLastMonth = now()->subMonthNoOverflow()->startOfMonth();

        $sales = $this->sum(Booking::query()->where('partner_id', $partnerId)->where('status', BookingStatus::Confirmed), $startOfMonth);
        $salesLast = $this->sum(Booking::query()->where('partner_id', $partnerId)->where('status', BookingStatus::Confirmed), $startOfLastMonth);

        $bookings = $this->count(Booking::query()->where('partner_id', $partnerId), $startOfMonth);
        $bookingsLast = $this->count(Booking::query()->where('partner_id', $partnerId), $startOfLastMonth);

        $visas = $this->count(VisaRequest::query()->where('partner_id', $partnerId), $startOfMonth);
        $visasLast = $this->count(VisaRequest::query()->where('partner_id', $partnerId), $startOfLastMonth);

        $approval = $this->approvalRate($partnerId);

        return [
            'monthly_sales' => ['value' => $sales, 'change' => $this->delta($sales, $salesLast)],
            'bookings' => ['value' => $bookings, 'change' => $this->delta($bookings, $bookingsLast)],
            'visa_requests' => ['value' => $visas, 'change' => $this->delta($visas, $visasLast)],
            'approval_rate' => ['value' => $approval, 'change' => null],
        ];
    }

    /** الحجزات آخر 14 يوم — الرسم البياني */
    public function bookingsChart(User $user, int $days = 14): array
    {
        $from = now()->subDays($days - 1)->startOfDay();

        $rows = Booking::query()
            ->where('partner_id', $user->partner_id)
            ->where('created_at', '>=', $from)
            ->selectRaw('DATE(created_at) as day, count(*) as total')
            ->groupBy('day')
            ->pluck('total', 'day');

        $out = [];
        for ($i = 0; $i < $days; $i++) {
            $date = $from->copy()->addDays($i);
            $out[] = [
                'date' => $date->toDateString(),
                'day' => (int) $date->format('j'),
                'count' => (int) ($rows[$date->toDateString()] ?? 0),
            ];
        }

        return $out;
    }

    /** مطلوب منك اليوم */
    public function todayTasks(User $user): array
    {
        $partnerId = $user->partner_id;

        return [
            'new_visa_requests' => VisaRequest::query()->where('partner_id', $partnerId)->where('status', VisaRequestStatus::New)->count(),
            'incomplete_documents' => VisaRequest::query()->where('partner_id', $partnerId)->where('status', VisaRequestStatus::Incomplete)->count(),
            'new_bookings_24h' => Booking::query()->where('partner_id', $partnerId)->where('created_at', '>=', now()->subDay())->count(),
            'starting_this_week' => Trip::query()
                ->where('partner_id', $partnerId)
                ->where('status', TripStatus::Published)
                ->whereHas('departures', fn ($q) => $q->whereBetween('date', [now(), now()->endOfWeek()]))
                ->count(),
        ];
    }

    /** اكتمال الرحلات القادمة */
    public function upcomingTrips(User $user, int $limit = 4): array
    {
        return Trip::query()
            ->where('partner_id', $user->partner_id)
            ->where('status', TripStatus::Published)
            ->with(['images' => fn ($q) => $q->where('is_cover', true), 'departures' => fn ($q) => $q->where('date', '>=', now())->orderBy('date')->limit(1)])
            ->whereHas('departures', fn ($q) => $q->where('date', '>=', now()))
            ->get()
            ->sortBy(fn ($t) => $t->departures->first()?->date)
            ->take($limit)
            ->map(fn (Trip $t) => [
                'id' => $t->id,
                'name' => $t->name,
                'destination' => $t->destination,
                'cover' => $t->images->first()?->path,
                'next_departure' => $t->departures->first()?->date->toDateString(),
                'booked' => $t->bookedSeats(),
                'capacity' => $t->totalSeats(),
                'occupancy' => $t->occupancyPercent(),
            ])
            ->values()
            ->all();
    }

    /** نشاط الفريق */
    public function teamActivity(User $user, int $limit = 10): array
    {
        return Activity::query()
            ->where('partner_id', $user->partner_id)
            ->with('user:id,name')
            ->latest()
            ->take($limit)
            ->get()
            ->map(fn (Activity $a) => [
                'id' => $a->id,
                'user' => $a->user?->name,
                'description' => $a->description,
                'module' => $a->module,
                'at' => $a->created_at->toIso8601String(),
                'ago' => $a->created_at->diffForHumans(),
            ])
            ->all();
    }

    private function approvalRate(int $partnerId): int
    {
        $reviewed = VisaDocument::query()->whereHas('request', fn ($q) => $q->where('partner_id', $partnerId))
            ->whereIn('status', [VisaDocumentStatus::Approved, VisaDocumentStatus::Rejected])->count();

        if ($reviewed === 0) {
            return 0;
        }

        $approved = VisaDocument::query()->whereHas('request', fn ($q) => $q->where('partner_id', $partnerId))
            ->where('status', VisaDocumentStatus::Approved)->count();

        return (int) round($approved / $reviewed * 100);
    }

    private function sum($query, Carbon $from): float
    {
        return (float) (clone $query)->where('created_at', '>=', $from)->sum('total_amount');
    }

    private function count($query, Carbon $from): int
    {
        return (clone $query)->where('created_at', '>=', $from)->count();
    }

    private function delta(float|int $now, float|int $prev): ?float
    {
        if ($prev == 0) {
            return null;
        }

        return round(($now - $prev) / $prev * 100, 1);
    }
}
