<?php

namespace App\Services\Admin;

use App\Models\Booking;
use App\Models\OrganizationDocument;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\SettlementPeriod;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

class FinanceOverviewService
{
    /**
     * @return array<string, mixed>
     */
    public function summary(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $days = max(1, (int) $from->diffInDays($to));
        $previousTo = $from->subSecond();
        $previousFrom = $previousTo->subDays($days);

        $current = $this->period($from, $to);
        $previous = $this->period($previousFrom, $previousTo);

        $settlements = SettlementPeriod::query()
            ->with(['organization:id,name,type', 'payoutRequest:id,reference,status'])
            ->whereIn('status', [
                SettlementPeriod::STATUS_PENDING,
                SettlementPeriod::STATUS_FAILED,
                SettlementPeriod::STATUS_RESERVED,
                SettlementPeriod::STATUS_PROCESSING,
            ])
            ->orderByDesc('period_start')
            ->limit(30)
            ->get();

        $heldOrganizationIds = OrganizationDocument::query()
            ->where('expires_at', '<', CarbonImmutable::today()->toDateString())
            ->whereIn('status', [
                OrganizationDocument::STATUS_VERIFIED,
                OrganizationDocument::STATUS_EXPIRED,
            ])
            ->pluck('organization_id')
            ->unique();

        $transactions = $this->transactions();

        return [
            'period' => [
                'from' => $from->toDateString(),
                'to' => $to->toDateString(),
                'previous_from' => $previousFrom->toDateString(),
                'previous_to' => $previousTo->toDateString(),
            ],
            'currency' => 'USD',
            'kpis' => [
                'total_payments' => $this->kpi($current['payments_cents'], $previous['payments_cents']),
                'platform_commission' => $this->kpi($current['commission_cents'], $previous['commission_cents']),
                'available_dues' => $this->kpi($current['available_dues_cents'], $previous['available_dues_cents']),
                'refunded' => $this->kpi($current['refunded_cents'], $previous['refunded_cents'], true),
            ],
            'commission_by_service' => $this->commissionByService($from, $to),
            'settlements' => $settlements->map(fn (SettlementPeriod $period) => $this->settlementRow($period, $heldOrganizationIds)),
            'recent_transactions' => $transactions,
            'document_holds' => [
                'organizations' => $heldOrganizationIds->count(),
                'settlements' => $settlements->filter(fn (SettlementPeriod $period) => $heldOrganizationIds->contains($period->organization_id))->count(),
            ],
        ];
    }

    /**
     * @return array<string, int|float>
     */
    private function period(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $payments = Payment::query()
            ->where('status', Payment::STATUS_CAPTURED)
            ->whereBetween('captured_at', [$from, $to])
            ->selectRaw('COALESCE(SUM(amount_cents), 0) as total, COUNT(*) as count')
            ->first();

        $bookingIds = Payment::query()
            ->where('status', Payment::STATUS_CAPTURED)
            ->whereBetween('captured_at', [$from, $to])
            ->select('booking_id');

        $bookings = Booking::query()
            ->whereIn('id', $bookingIds)
            ->selectRaw('COALESCE(SUM(commission_cents), 0) as commission')
            ->first();

        $refunds = Refund::query()
            ->where('status', Refund::STATUS_SUCCEEDED)
            ->whereBetween('succeeded_at', [$from, $to])
            ->sum('amount_cents');

        $available = SettlementPeriod::query()
            ->where('status', SettlementPeriod::STATUS_PENDING)
            ->whereBetween('period_end', [$from->toDateString(), $to->toDateString()])
            ->sum('due_cents');

        return [
            'payments_cents' => (int) ($payments->total ?? 0),
            'payments_count' => (int) ($payments->count ?? 0),
            'commission_cents' => (int) ($bookings->commission ?? 0),
            'refunded_cents' => (int) $refunds,
            'available_dues_cents' => (int) $available,
        ];
    }

    /**
     * @return array{value_cents:int,previous_cents:int,delta_pct:?float}
     */
    private function kpi(int $value, int $previous, bool $negative = false): array
    {
        $signed = $negative ? -$value : $value;
        $signedPrevious = $negative ? -$previous : $previous;

        return [
            'value_cents' => $signed,
            'previous_cents' => $signedPrevious,
            'delta_pct' => $previous === 0 ? null : round((($value - $previous) / abs($previous)) * 100, 1),
        ];
    }

    /**
     * @return array<int, array{service:string,commission_cents:int}>
     */
    private function commissionByService(CarbonImmutable $from, CarbonImmutable $to): array
    {
        return Booking::query()
            ->whereIn('status', [Booking::STATUS_CONFIRMED, Booking::STATUS_COMPLETED])
            ->whereBetween('confirmed_at', [$from, $to])
            ->selectRaw('service, COALESCE(SUM(commission_cents), 0) as commission_cents')
            ->groupBy('service')
            ->orderBy('service')
            ->get()
            ->map(fn ($row) => [
                'service' => $row->service,
                'commission_cents' => (int) $row->commission_cents,
            ])
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function transactions(): array
    {
        $payments = Payment::query()
            ->with(['booking:id,reference,service,user_id', 'booking.user:id,name'])
            ->latest('id')
            ->limit(10)
            ->get()
            ->map(fn (Payment $payment) => [
                'reference' => $payment->reference,
                'kind' => $payment->booking?->service,
                'customer' => $payment->booking?->user?->name,
                'method' => $payment->card_brand
                    ? $payment->card_brand.' •••• '.$payment->card_last4
                    : $payment->provider,
                'amount_cents' => $payment->status === Payment::STATUS_CAPTURED ? (int) $payment->amount_cents : 0,
                'currency' => 'USD',
                'status' => $payment->status,
                'created_at' => $payment->created_at?->toISOString(),
            ]);

        $refunds = Refund::query()
            ->with(['booking:id,reference,service,user_id', 'booking.user:id,name'])
            ->latest('id')
            ->limit(5)
            ->get()
            ->map(fn (Refund $refund) => [
                'reference' => $refund->reference,
                'kind' => 'refund',
                'customer' => $refund->booking?->user?->name,
                'method' => $refund->provider ?? 'manual',
                'amount_cents' => -1 * (int) $refund->amount_cents,
                'currency' => 'USD',
                'status' => $refund->status,
                'created_at' => $refund->created_at?->toISOString(),
            ]);

        return $payments->concat($refunds)
            ->sortByDesc('created_at')
            ->take(10)
            ->values()
            ->all();
    }

    /**
     * @param  Collection<int, int>  $heldOrganizationIds
     * @return array<string, mixed>
     */
    private function settlementRow(SettlementPeriod $period, $heldOrganizationIds): array
    {
        $held = $heldOrganizationIds->contains($period->organization_id);

        return [
            'id' => $period->id,
            'organization' => $period->organization?->name,
            'kind' => $period->organization?->type,
            'period_start' => $period->period_start?->toDateString(),
            'period_end' => $period->period_end?->toDateString(),
            'gross_cents' => (int) $period->sales_cents,
            'commission_cents' => abs((int) $period->commission_cents),
            'net_cents' => (int) $period->due_cents,
            'status' => $held && $period->status === SettlementPeriod::STATUS_PENDING ? 'document_expired' : $period->status,
            'document_hold' => $held,
            'payout' => $period->payoutRequest?->reference,
            'currency' => 'USD',
        ];
    }
}
