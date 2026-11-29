<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\Refund;
use App\Services\Admin\FinanceOverviewService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FinanceReportController extends Controller
{
    public function summary(Request $request, FinanceOverviewService $finance): JsonResponse
    {
        $validated = $request->validate([
            'from' => ['sometimes', 'date'],
            'to' => ['sometimes', 'date', 'after_or_equal:from'],
        ]);

        $from = CarbonImmutable::parse($validated['from'] ?? now()->startOfMonth()->toDateString())->startOfDay();
        $to = CarbonImmutable::parse($validated['to'] ?? now()->toDateString())->endOfDay();

        return response()->json(['data' => $finance->summary($from, $to)]);
    }

    public function taxReport(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'from' => ['sometimes', 'date'],
            'to' => ['sometimes', 'date', 'after_or_equal:from'],
        ]);

        $from = CarbonImmutable::parse($validated['from'] ?? now()->startOfMonth()->toDateString())->startOfDay();
        $to = CarbonImmutable::parse($validated['to'] ?? now()->toDateString())->endOfDay();

        $capturedBookingIds = Payment::query()
            ->where('status', Payment::STATUS_CAPTURED)
            ->whereBetween('captured_at', [$from, $to])
            ->select('booking_id');

        $bookings = DB::table('bookings')
            ->whereIn('id', $capturedBookingIds)
            ->selectRaw(
                'COUNT(*) as bookings_count, '
                .'COALESCE(SUM(total_cents), 0) as gross_cents, '
                .'COALESCE(SUM(taxes_cents), 0) as taxes_cents, '
                .'COALESCE(SUM(fees_cents), 0) as fees_cents, '
                .'COALESCE(SUM(commission_cents), 0) as commission_cents'
            )
            ->first();

        $refunds = Refund::query()
            ->where('status', Refund::STATUS_SUCCEEDED)
            ->whereBetween('succeeded_at', [$from, $to])
            ->selectRaw('COUNT(*) as count, COALESCE(SUM(amount_cents), 0) as amount_cents')
            ->first();

        $gross = (int) ($bookings->gross_cents ?? 0);
        $refunded = (int) ($refunds->amount_cents ?? 0);

        return response()->json([
            'data' => [
                'from' => $from->toDateString(),
                'to' => $to->toDateString(),
                'currency' => 'USD',
                'bookings_count' => (int) ($bookings->bookings_count ?? 0),
                'gross_captured_cents' => $gross,
                'taxes_cents' => (int) ($bookings->taxes_cents ?? 0),
                'fees_cents' => (int) ($bookings->fees_cents ?? 0),
                'commission_cents' => (int) ($bookings->commission_cents ?? 0),
                'refunds_count' => (int) ($refunds->count ?? 0),
                'refunds_cents' => $refunded,
                'net_revenue_cents' => $gross - $refunded,
            ],
        ]);
    }
}
