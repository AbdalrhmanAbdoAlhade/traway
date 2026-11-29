<?php

namespace App\Services\Company;

use App\Models\Booking;
use App\Models\Membership;
use App\Models\Organization;
use App\Models\Review;
use App\Models\Tour;
use App\Models\TourSlot;
use Carbon\CarbonImmutable;

/**
 * Company workspace numbers. Every value is read from the tenant's own rows;
 * no cross-organization aggregate is exposed.
 */
class CompanyDashboardService
{
    /**
     * @return array<string, mixed>
     */
    public function overview(Organization $organization): array
    {
        $organizationId = (int) $organization->getKey();

        $tours = Tour::query()->where('organization_id', $organizationId);

        $tourCounts = (clone $tours)
            ->selectRaw('status, COUNT(*) as count')
            ->groupBy('status')
            ->pluck('count', 'status');

        $upcomingSlots = TourSlot::query()
            ->whereHas('tour', fn ($query) => $query->where('organization_id', $organizationId))
            ->where('status', TourSlot::STATUS_OPEN)
            ->where('starts_at', '>', now())
            ->selectRaw('COUNT(*) as departures, COALESCE(SUM(capacity), 0) as seats, COALESCE(SUM(booked_count), 0) as booked')
            ->first();

        $bookings = Booking::query()
            ->where('organization_id', $organizationId)
            ->where('service', Booking::SERVICE_TOUR);

        $revenue = (clone $bookings)
            ->whereIn('status', [Booking::STATUS_CONFIRMED, Booking::STATUS_COMPLETED])
            ->sum('total_cents');

        $last30 = (clone $bookings)
            ->whereIn('status', [Booking::STATUS_CONFIRMED, Booking::STATUS_COMPLETED])
            ->where('confirmed_at', '>=', CarbonImmutable::now()->subDays(30))
            ->sum('total_cents');

        $tourIds = (clone $tours)->pluck('id');

        $pendingReviews = $tourIds->isEmpty()
            ? 0
            : Review::query()
                ->where('reviewable_type', 'tour')
                ->whereIn('reviewable_id', $tourIds)
                ->where('status', Review::STATUS_PENDING)
                ->count();

        return [
            'tours' => [
                'total' => (int) (clone $tours)->count(),
                'by_status' => $tourCounts,
                'published' => (int) ($tourCounts[Tour::STATUS_PUBLISHED] ?? 0),
                'in_review' => (int) ($tourCounts[Tour::STATUS_IN_REVIEW] ?? 0),
            ],
            'departures' => [
                'upcoming' => (int) ($upcomingSlots->departures ?? 0),
                'seats' => (int) ($upcomingSlots->seats ?? 0),
                'booked_seats' => (int) ($upcomingSlots->booked ?? 0),
            ],
            'bookings' => [
                'total' => (int) (clone $bookings)->count(),
                'pending_payment' => (int) (clone $bookings)->where('status', Booking::STATUS_PENDING_PAYMENT)->count(),
                'confirmed' => (int) (clone $bookings)->where('status', Booking::STATUS_CONFIRMED)->count(),
                'cancelled' => (int) (clone $bookings)->whereIn('status', [Booking::STATUS_CANCELLED, Booking::STATUS_REFUNDED])->count(),
            ],
            'revenue' => [
                'total_cents' => (int) $revenue,
                'last_30_days_cents' => (int) $last30,
            ],
            'reviews' => [
                'pending_moderation' => $pendingReviews,
            ],
            'team' => [
                'active_members' => Membership::query()
                    ->where('organization_id', $organizationId)
                    ->where('status', Membership::STATUS_ACTIVE)
                    ->count(),
            ],
            'commission_rate_bp' => (int) $organization->commission_rate_bp,
        ];
    }
}
