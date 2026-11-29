<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\AccountDeletionRequest;
use App\Models\Booking;
use App\Models\EsimOrder;
use App\Models\Organization;
use App\Models\Payment;
use App\Models\PayoutRequest;
use App\Models\Refund;
use App\Models\Review;
use App\Models\User;
use App\Models\VisaApplication;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;

/**
 * Platform dashboard. Every number is read from the database; nothing is
 * estimated. Queues are the actionable work, not vanity counts.
 */
class OverviewController extends Controller
{
    public function show(): JsonResponse
    {
        $now = CarbonImmutable::now();

        $bookingsByStatus = Booking::query()
            ->selectRaw('status, COUNT(*) as count, COALESCE(SUM(total_cents), 0) as total_cents')
            ->groupBy('status')
            ->get();

        $bookingsByService = Booking::query()
            ->selectRaw('service, COUNT(*) as count')
            ->groupBy('service')
            ->get();

        $captured = Payment::query()
            ->where('status', Payment::STATUS_CAPTURED)
            ->selectRaw('COUNT(*) as count, COALESCE(SUM(amount_cents), 0) as amount_cents')
            ->first();

        $revenue = [
            'total_cents' => (int) ($captured->amount_cents ?? 0),
            'today_cents' => $this->capturedSince($now->startOfDay()),
            'last_7_days_cents' => $this->capturedSince($now->subDays(7)),
            'last_30_days_cents' => $this->capturedSince($now->subDays(30)),
        ];

        $pendingRefunds = Refund::query()->where('status', Refund::STATUS_PENDING_APPROVAL);
        $requestedPayouts = PayoutRequest::query()->where('status', PayoutRequest::STATUS_REQUESTED);

        $topPartnerRows = Booking::query()
            ->whereIn('status', [Booking::STATUS_CONFIRMED, Booking::STATUS_COMPLETED])
            ->whereNotNull('organization_id')
            ->where('confirmed_at', '>=', $now->subDays(30))
            ->selectRaw('organization_id, COUNT(*) as bookings, COALESCE(SUM(total_cents), 0) as revenue_cents')
            ->groupBy('organization_id')
            ->orderByDesc('revenue_cents')
            ->limit(5)
            ->get();

        $partnerNames = Organization::query()
            ->whereIn('id', $topPartnerRows->pluck('organization_id'))
            ->pluck('name', 'id');

        return response()->json([
            'data' => [
                'users' => [
                    'total' => User::query()->count(),
                    'active' => User::query()->where('status', 'active')->count(),
                ],
                'organizations' => [
                    'total' => Organization::query()->count(),
                    'active' => Organization::query()->where('status', Organization::STATUS_ACTIVE)->count(),
                    'partners' => Organization::query()->where('type', '!=', Organization::TYPE_PLATFORM)->count(),
                ],
                'bookings' => [
                    'total' => Booking::query()->count(),
                    'by_status' => $bookingsByStatus,
                    'by_service' => $bookingsByService,
                    'today' => Booking::query()->whereDate('created_at', $now->toDateString())->count(),
                ],
                'payments' => [
                    'captured_count' => (int) ($captured->count ?? 0),
                    'captured_amount_cents' => (int) ($captured->amount_cents ?? 0),
                ],
                'revenue' => $revenue,
                'queues' => [
                    'refunds' => [
                        'count' => (clone $pendingRefunds)->count(),
                        'amount_cents' => (int) (clone $pendingRefunds)->sum('amount_cents'),
                    ],
                    'payouts' => [
                        'count' => (clone $requestedPayouts)->count(),
                        'amount_cents' => (int) (clone $requestedPayouts)->sum('amount_cents'),
                    ],
                    'visa_applications' => VisaApplication::query()
                        ->whereIn('status', [
                            VisaApplication::STATUS_SUBMITTED,
                            VisaApplication::STATUS_UNDER_REVIEW,
                            VisaApplication::STATUS_DOCUMENTS_REQUIRED,
                        ])->count(),
                    'reviews' => Review::query()->where('status', Review::STATUS_PENDING)->count(),
                    'esim_orders' => EsimOrder::query()->where('status', EsimOrder::STATUS_PENDING)->count(),
                    'deletion_requests' => AccountDeletionRequest::query()->pending()->count(),
                ],
                'pending' => [
                    'refunds' => (clone $pendingRefunds)->count(),
                    'payouts' => (clone $requestedPayouts)->count(),
                ],
                'recent_bookings' => Booking::query()
                    ->with(['user:id,name,email', 'organization:id,name,type'])
                    ->latest('id')
                    ->limit(8)
                    ->get()
                    ->map(fn (Booking $booking) => [
                        'id' => $booking->id,
                        'reference' => $booking->reference,
                        'service' => $booking->service,
                        'status' => $booking->status,
                        'total_cents' => $booking->total_cents,
                        'currency' => $booking->currency,
                        'customer' => $booking->user?->name,
                        'organization' => $booking->organization?->name,
                        'created_at' => $booking->created_at?->toISOString(),
                    ]),
                'top_partners' => $topPartnerRows->map(fn ($row) => [
                    'organization_id' => (int) $row->organization_id,
                    'organization' => $partnerNames[$row->organization_id] ?? null,
                    'bookings' => (int) $row->bookings,
                    'revenue_cents' => (int) $row->revenue_cents,
                ]),
            ],
        ]);
    }

    private function capturedSince(\DateTimeInterface $moment): int
    {
        return (int) Payment::query()
            ->where('status', Payment::STATUS_CAPTURED)
            ->where('captured_at', '>=', $moment)
            ->sum('amount_cents');
    }
}
