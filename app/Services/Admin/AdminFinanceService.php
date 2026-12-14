<?php

namespace App\Services\Admin;

use App\Enums\PartnerType;
use App\Models\Booking;
use App\Models\EsimOrder;
use App\Models\FlightBooking;
use App\Models\HotelBooking;
use App\Models\Partner;
use App\Models\PartnerPayout;
use App\Models\VisaRequest;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class AdminFinanceService
{
    /** الكروت: عمولة المنصة هذا الشهر / مستحقات الشركاء / كشوف معلقة / إجمالي مبيعات */
    public function stats(): array
    {
        $from = now()->startOfMonth();

        $platformCommission = $this->platformCommission($from, now());

        $partnerNet = PartnerPayout::where('status', 'pending')->sum('net_payable');

        $pendingPayouts = PartnerPayout::where('status', 'pending')->count();

        $grossSales = $this->grossSales($from, now());

        return [
            'platform_commission' => ['value' => round($platformCommission, 2)],
            'partner_payable' => ['value' => round((float) $partnerNet, 2)],
            'pending_payouts' => ['value' => $pendingPayouts],
            'gross_sales' => ['value' => round($grossSales, 2)],
        ];
    }

    /** جدول الشركاء مع أرصدتهم المستحقة + نسبة العمولة */
    public function partnerBalances(array $filters): LengthAwarePaginator
    {
        return Partner::query()
            ->when($filters['q'] ?? null, fn ($q, $s) => $q->where('name', 'like', "%{$s}%"))
            ->when($filters['type'] ?? null, fn ($q, $t) => $q->where('type', $t))
            ->with(['payouts' => fn ($q) => $q->where('status', 'pending')->latest()])
            ->paginate($filters['per_page'] ?? 15)
            ->through(function (Partner $p) {
                $gross = $this->partnerGrossSinceLastPayout($p);
                $rate = (float) $p->commission_rate;
                $commission = round($gross * $rate / 100, 2);

                return [
                    'id' => $p->id,
                    'name' => $p->name,
                    'type' => $p->type->value,
                    'type_label' => $p->isHotel() ? 'فندق' : 'شركة سياحة',
                    'commission_rate' => $rate,
                    'gross_pending' => round($gross, 2),
                    'platform_commission' => $commission,
                    'net_payable' => round($gross - $commission, 2),
                    'last_payout_at' => $p->payouts->first()?->created_at?->toIso8601String(),
                    'pending_payouts' => $p->payouts->count(),
                ];
            });
    }

    /** قائمة كشوف التحويل */
    public function payouts(array $filters): LengthAwarePaginator
    {
        return PartnerPayout::query()
            ->with('partner:id,name,name_ar,name_en,type')
            ->when($filters['q'] ?? null, function ($q, $s) {
                $q->whereHas('partner', fn ($sub) => $sub->where(function ($p) use ($s) {
                    $p->where('name_ar', 'like', "%{$s}%")
                        ->orWhere('name_en', 'like', "%{$s}%");
                }))
                    ->orWhere('reference', 'like', "%{$s}%");
            })
            ->when($filters['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->when($filters['partner_id'] ?? null, fn ($q, $id) => $q->where('partner_id', $id))
            ->latest()
            ->paginate($filters['per_page'] ?? 15)
            ->through(fn (PartnerPayout $p) => $this->formatPayout($p));
    }

    /** إنشاء كشف تحويل لشريك في فترة معينة */
    public function createPayout(Partner $partner, array $data): PartnerPayout
    {
        $from = Carbon::parse($data['period_from'])->startOfDay();
        $to = Carbon::parse($data['period_to'])->endOfDay();

        $gross = $this->partnerGrossBetween($partner, $from, $to);
        $rate = (float) $partner->commission_rate;
        $commission = round($gross * $rate / 100, 2);
        $net = round($gross - $commission, 2);

        return PartnerPayout::create([
            'partner_id' => $partner->id,
            'reference' => PartnerPayout::generateReference(),
            'period_from' => $from->toDateString(),
            'period_to' => $to->toDateString(),
            'gross_sales' => $gross,
            'commission_rate' => $rate,
            'platform_commission' => $commission,
            'net_payable' => $net,
            'status' => 'pending',
            'notes' => $data['notes'] ?? null,
        ]);
    }

    public function markPaid(PartnerPayout $payout, string $paymentReference): PartnerPayout
    {
        $payout->update([
            'status' => 'paid',
            'paid_at' => now(),
            'payment_reference' => $paymentReference,
        ]);

        return $payout->fresh();
    }

    public function cancel(PartnerPayout $payout): PartnerPayout
    {
        $payout->update(['status' => 'cancelled']);

        return $payout->fresh();
    }

    // -------- حسابات المبيعات --------

    private function platformCommission(Carbon $from, Carbon $to): float
    {
        return (float) (
            FlightBooking::query()->whereBetween('created_at', [$from, $to])->whereNotIn('status', ['cancelled', 'refunded'])->sum('commission_amount')
            + HotelBooking::query()->whereBetween('created_at', [$from, $to])->whereIn('status', ['confirmed', 'checked_in', 'checked_out'])->sum('commission_amount')
            + Booking::query()->whereBetween('created_at', [$from, $to])->where('status', 'confirmed')->sum('commission_amount')
            + VisaRequest::query()->whereBetween('created_at', [$from, $to])->sum('commission_amount')
            + EsimOrder::query()->whereBetween('created_at', [$from, $to])->whereNotIn('status', ['refunded'])->sum('commission_amount')
        );
    }

    private function grossSales(Carbon $from, Carbon $to): float
    {
        return (float) (
            FlightBooking::query()->whereBetween('created_at', [$from, $to])->whereNotIn('status', ['cancelled', 'refunded'])->sum('amount')
            + HotelBooking::query()->whereBetween('created_at', [$from, $to])->whereIn('status', ['confirmed', 'checked_in', 'checked_out'])->sum('total_amount')
            + Booking::query()->whereBetween('created_at', [$from, $to])->where('status', 'confirmed')->sum('total_amount')
            + VisaRequest::query()->whereBetween('created_at', [$from, $to])->sum('amount')
            + EsimOrder::query()->whereBetween('created_at', [$from, $to])->whereNotIn('status', ['refunded'])->sum('amount')
        );
    }

    /** مبيعات شريك منذ آخر كشف مدفوع (أو منذ البداية) */
    private function partnerGrossSinceLastPayout(Partner $partner): float
    {
        $lastPaid = PartnerPayout::query()
            ->where('partner_id', $partner->id)
            ->where('status', 'paid')
            ->latest('period_to')
            ->first();

        $from = $lastPaid?->period_to?->addDay() ?? now()->startOfYear();

        return $this->partnerGrossBetween($partner, $from, now());
    }

    private function partnerGrossBetween(Partner $partner, Carbon $from, Carbon $to): float
    {
        return (float) (
            FlightBooking::query()->where('partner_id', $partner->id)->whereBetween('created_at', [$from, $to])->whereNotIn('status', ['cancelled', 'refunded'])->sum('amount')
            + HotelBooking::query()->where('partner_id', $partner->id)->whereBetween('created_at', [$from, $to])->whereIn('status', ['confirmed', 'checked_in', 'checked_out'])->sum('total_amount')
            + Booking::query()->where('partner_id', $partner->id)->whereBetween('created_at', [$from, $to])->where('status', 'confirmed')->sum('total_amount')
            + VisaRequest::query()->where('partner_id', $partner->id)->whereBetween('created_at', [$from, $to])->sum('amount')
        );
    }

    private function formatPayout(PartnerPayout $p): array
    {
        return [
            'id' => $p->id,
            'reference' => $p->reference,
            'partner' => [
                'id' => $p->partner?->id,
                'name' => $p->partner?->name,
                'type' => $p->partner?->type->value,
            ],
            'period_from' => $p->period_from?->toDateString(),
            'period_to' => $p->period_to?->toDateString(),
            'gross_sales' => (float) $p->gross_sales,
            'commission_rate' => (float) $p->commission_rate,
            'platform_commission' => (float) $p->platform_commission,
            'net_payable' => (float) $p->net_payable,
            'status' => $p->status,
            'status_label' => $this->payoutStatusLabel($p->status),
            'paid_at' => $p->paid_at?->toIso8601String(),
            'payment_reference' => $p->payment_reference,
            'created_at' => $p->created_at?->toIso8601String(),
        ];
    }

    private function payoutStatusLabel(string $status): string
    {
        return match ($status) {
            'pending' => 'بانتظار الدفع',
            'paid' => 'مدفوع',
            'cancelled' => 'ملغي',
            default => $status,
        };
    }
}
