<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\HotelBookingStatus;
use App\Enums\VisaRequestStatus;
use App\Models\Booking;
use App\Models\FlightBooking;
use App\Models\HotelBooking;
use App\Models\Partner;
use App\Models\PartnerPayout;
use App\Models\User;
use App\Models\VisaRequest;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;

/**
 * التقارير المالية للشريك (فندق أو شركة سياحية).
 *
 * يعرض للشريك بياناته المالية فقط (المبيعات، عمولة المنصة، الصافي المستحق،
 * كشوف التحويل الخاصة به) — وهو ما يلبي صفحة «المالية» في لوحة الفندق/الشركة.
 *
 * جميع الاستعلامات محصورة بـ partner_id الخاص بالمستخدم المسجّل دخوله.
 */
class PartnerFinanceService
{
    /** الكروت العلوية لصفحة المالية */
    public function stats(User $user): array
    {
        $partner = $user->partner;
        $partnerId = $user->partner_id;

        $from = now()->startOfMonth();
        $to = now();

        $grossThisMonth = $this->grossBetween($partner, $from, $to);
        $prevFrom = now()->subMonthNoOverflow()->startOfMonth();
        $prevTo = now()->subMonthNoOverflow()->endOfMonth();
        $grossPrevMonth = $this->grossBetween($partner, $prevFrom, $prevTo);

        $commissionThisMonth = $this->commissionBetween($partner, $from, $to);
        $commissionPrevMonth = $this->commissionBetween($partner, $prevFrom, $prevTo);

        $netThisMonth = round($grossThisMonth - $commissionThisMonth, 2);

        // المستحق غير المدفوع = المبيعات منذ آخر كشف مدفوع - ما تم دفعه
        $pendingGross = $this->grossSinceLastPaidPayout($partner);
        $pendingCommission = $this->commissionSinceLastPaidPayout($partner);
        $netPayable = round($pendingGross - $pendingCommission, 2);

        $pendingPayoutsCount = PartnerPayout::query()
            ->where('partner_id', $partnerId)
            ->where('status', 'pending')
            ->count();

        $lastPayout = PartnerPayout::query()
            ->where('partner_id', $partnerId)
            ->where('status', 'paid')
            ->latest('paid_at')
            ->first();

        return [
            'period' => [
                'from' => $from->toDateString(),
                'to' => $to->toDateString(),
                'label' => $from->locale('ar')->monthName . ' ' . $from->year,
            ],
            'gross_sales' => [
                'value' => round($grossThisMonth, 2),
                'change' => $this->delta($grossThisMonth, $grossPrevMonth),
            ],
            'platform_commission' => [
                'value' => round($commissionThisMonth, 2),
                'change' => $this->delta($commissionThisMonth, $commissionPrevMonth),
                'rate' => (float) $partner->commission_rate,
            ],
            'net_revenue' => [
                'value' => $netThisMonth,
                'change' => null,
            ],
            'net_payable' => [
                'value' => $netPayable,
                // عدد الكشوف المعلّقة تساعد الواجهة على إظهار شارة "بانتظار التحويل"
                'pending_payouts' => $pendingPayoutsCount,
            ],
            'last_payout_at' => $lastPayout?->paid_at?->toIso8601String(),
        ];
    }

    /** رسم بياني لمبيعات آخر N يوم */
    public function chart(User $user, int $days = 14): array
    {
        $partner = $user->partner;
        $from = now()->subDays($days - 1)->startOfDay();
        $to = now()->endOfDay();

        $rows = $this->dailyGrossSeries($partner, $from, $to);

        $out = [];
        for ($i = 0; $i < $days; $i++) {
            $date = $from->copy()->addDays($i);
            $key = $date->toDateString();
            $out[] = [
                'date' => $key,
                'day' => (int) $date->format('j'),
                'month' => $date->locale('ar')->monthName,
                'gross' => (float) ($rows[$key] ?? 0),
            ];
        }

        return $out;
    }

    /** تفصيل المبيعات حسب نوع الخدمة في الفترة الحالية (الشهر) */
    public function breakdown(User $user): array
    {
        $partner = $user->partner;
        $from = now()->startOfMonth();
        $to = now();

        $items = [];

        if ($partner->isHotel()) {
            $items[] = $this->breakdownItem(
                label: 'حجوزات الفندق',
                gross: $this->sumHotelBookings($partner, $from, $to),
                commission: $this->sumHotelCommission($partner, $from, $to),
                count: $this->countHotelBookings($partner, $from, $to),
            );
        }

        if ($partner->isTourismCompany()) {
            $tripsGross = $this->sumTrips($partner, $from, $to);
            $tripsCommission = $this->sumTripsCommission($partner, $from, $to);
            $tripsCount = $this->countTrips($partner, $from, $to);
            $items[] = $this->breakdownItem('رحلات وبرامج', $tripsGross, $tripsCommission, $tripsCount);

            $visaGross = $this->sumVisas($partner, $from, $to);
            $visaCommission = $this->sumVisasCommission($partner, $from, $to);
            $visaCount = $this->countVisas($partner, $from, $to);
            $items[] = $this->breakdownItem('تأشيرات', $visaGross, $visaCommission, $visaCount);

            $flightsGross = $this->sumFlights($partner, $from, $to);
            $flightsCommission = $this->sumFlightsCommission($partner, $from, $to);
            $flightsCount = $this->countFlights($partner, $from, $to);
            $items[] = $this->breakdownItem('حجوزات طيران', $flightsGross, $flightsCommission, $flightsCount);
        }

        return $items;
    }

    /** قائمة كشوف التحويل الخاصة بهذا الشريك فقط */
    public function payouts(User $user, array $filters): LengthAwarePaginator
    {
        return PartnerPayout::query()
            ->where('partner_id', $user->partner_id)
            ->when($filters['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->when($filters['q'] ?? null, fn ($q, $s) => $q->where('reference', 'like', "%{$s}%"))
            ->latest()
            ->paginate($filters['per_page'] ?? 15)
            ->through(fn (PartnerPayout $p) => $this->formatPayout($p));
    }

    /** تفاصيل كشف تحويل واحد (للتحقق من الملكية قبل العرض) */
    public function payout(User $user, int $payoutId): ?array
    {
        $payout = PartnerPayout::query()
            ->where('id', $payoutId)
            ->where('partner_id', $user->partner_id)
            ->first();

        return $payout ? $this->formatPayout($payout) : null;
    }

    // -------- حسابات المبيعات --------

    private function grossBetween(Partner $partner, Carbon $from, Carbon $to): float
    {
        return (float) (
            $this->sumHotelBookings($partner, $from, $to)
            + $this->sumTrips($partner, $from, $to)
            + $this->sumVisas($partner, $from, $to)
            + $this->sumFlights($partner, $from, $to)
        );
    }

    private function commissionBetween(Partner $partner, Carbon $from, Carbon $to): float
    {
        return (float) (
            $this->sumHotelCommission($partner, $from, $to)
            + $this->sumTripsCommission($partner, $from, $to)
            + $this->sumVisasCommission($partner, $from, $to)
            + $this->sumFlightsCommission($partner, $from, $to)
        );
    }

    private function grossSinceLastPaidPayout(Partner $partner): float
    {
        $from = $this->lastPaidPeriodEnd($partner)?->addDay() ?? now()->startOfYear();

        return $this->grossBetween($partner, $from, now());
    }

    private function commissionSinceLastPaidPayout(Partner $partner): float
    {
        $from = $this->lastPaidPeriodEnd($partner)?->addDay() ?? now()->startOfYear();

        return $this->commissionBetween($partner, $from, now());
    }

    /** تاريخ نهاية آخر كشف مدفوع للشريك — لتحديد بداية الفترة غير المحوّلة */
    private function lastPaidPeriodEnd(Partner $partner): ?Carbon
    {
        return PartnerPayout::query()
            ->where('partner_id', $partner->id)
            ->where('status', 'paid')
            ->latest('period_to')
            ->value('period_to');
    }

    /** سلسلة المبيعات اليومية للرسم البياني — تدمج كل مصادر الدخل للشريك */
    private function dailyGrossSeries(Partner $partner, Carbon $from, Carbon $to): array
    {
        $series = [];

        // حجوزات الفندق (للفنادق)
        if ($partner->isHotel()) {
            $this->mergeDaily(
                $series,
                HotelBooking::query()
                    ->where('partner_id', $partner->id)
                    ->whereBetween('created_at', [$from, $to])
                    ->whereIn('status', [
                        HotelBookingStatus::Confirmed->value,
                        HotelBookingStatus::CheckedIn->value,
                        HotelBookingStatus::CheckedOut->value,
                    ])
                    ->selectRaw('DATE(created_at) as day, SUM(total_amount) as total')
                    ->groupBy('day')
                    ->pluck('total', 'day'),
            );
        }

        // الرحلات (للشركات)
        if ($partner->isTourismCompany()) {
            $this->mergeDaily(
                $series,
                Booking::query()
                    ->where('partner_id', $partner->id)
                    ->where('status', BookingStatus::Confirmed)
                    ->whereBetween('created_at', [$from, $to])
                    ->selectRaw('DATE(created_at) as day, SUM(total_amount) as total')
                    ->groupBy('day')
                    ->pluck('total', 'day'),
            );

            $this->mergeDaily(
                $series,
                VisaRequest::query()
                    ->where('partner_id', $partner->id)
                    ->whereBetween('created_at', [$from, $to])
                    ->whereNotIn('status', [VisaRequestStatus::Rejected->value])
                    ->selectRaw('DATE(created_at) as day, SUM(amount) as total')
                    ->groupBy('day')
                    ->pluck('total', 'day'),
            );

            $this->mergeDaily(
                $series,
                FlightBooking::query()
                    ->where('partner_id', $partner->id)
                    ->whereBetween('created_at', [$from, $to])
                    ->whereNotIn('status', ['cancelled', 'refunded', 'failed'])
                    ->selectRaw('DATE(created_at) as day, SUM(amount) as total')
                    ->groupBy('day')
                    ->pluck('total', 'day'),
            );
        }

        return $series;
    }

    private function mergeDaily(array &$series, $rows): void
    {
        foreach ($rows as $day => $total) {
            $series[$day] = (float) ($series[$day] ?? 0) + (float) $total;
        }
    }

    // -------- مجاميع الخدمات --------

    private function sumHotelBookings(Partner $partner, Carbon $from, Carbon $to): float
    {
        if (! $partner->isHotel()) {
            return 0.0;
        }

        return (float) HotelBooking::query()
            ->where('partner_id', $partner->id)
            ->whereBetween('created_at', [$from, $to])
            ->whereIn('status', [
                HotelBookingStatus::Confirmed->value,
                HotelBookingStatus::CheckedIn->value,
                HotelBookingStatus::CheckedOut->value,
            ])
            ->sum('total_amount');
    }

    private function sumHotelCommission(Partner $partner, Carbon $from, Carbon $to): float
    {
        if (! $partner->isHotel()) {
            return 0.0;
        }

        return (float) HotelBooking::query()
            ->where('partner_id', $partner->id)
            ->whereBetween('created_at', [$from, $to])
            ->whereIn('status', [
                HotelBookingStatus::Confirmed->value,
                HotelBookingStatus::CheckedIn->value,
                HotelBookingStatus::CheckedOut->value,
            ])
            ->sum('commission_amount');
    }

    private function countHotelBookings(Partner $partner, Carbon $from, Carbon $to): int
    {
        if (! $partner->isHotel()) {
            return 0;
        }

        return (int) HotelBooking::query()
            ->where('partner_id', $partner->id)
            ->whereBetween('created_at', [$from, $to])
            ->whereIn('status', [
                HotelBookingStatus::Confirmed->value,
                HotelBookingStatus::CheckedIn->value,
                HotelBookingStatus::CheckedOut->value,
            ])
            ->count();
    }

    private function sumTrips(Partner $partner, Carbon $from, Carbon $to): float
    {
        if (! $partner->isTourismCompany()) {
            return 0.0;
        }

        return (float) Booking::query()
            ->where('partner_id', $partner->id)
            ->where('status', BookingStatus::Confirmed)
            ->whereBetween('created_at', [$from, $to])
            ->sum('total_amount');
    }

    private function sumTripsCommission(Partner $partner, Carbon $from, Carbon $to): float
    {
        if (! $partner->isTourismCompany()) {
            return 0.0;
        }

        return (float) Booking::query()
            ->where('partner_id', $partner->id)
            ->where('status', BookingStatus::Confirmed)
            ->whereBetween('created_at', [$from, $to])
            ->sum('commission_amount');
    }

    private function countTrips(Partner $partner, Carbon $from, Carbon $to): int
    {
        if (! $partner->isTourismCompany()) {
            return 0;
        }

        return (int) Booking::query()
            ->where('partner_id', $partner->id)
            ->where('status', BookingStatus::Confirmed)
            ->whereBetween('created_at', [$from, $to])
            ->count();
    }

    private function sumVisas(Partner $partner, Carbon $from, Carbon $to): float
    {
        if (! $partner->isTourismCompany()) {
            return 0.0;
        }

        return (float) VisaRequest::query()
            ->where('partner_id', $partner->id)
            ->whereBetween('created_at', [$from, $to])
            ->whereNotIn('status', [VisaRequestStatus::Rejected->value])
            ->sum('amount');
    }

    private function sumVisasCommission(Partner $partner, Carbon $from, Carbon $to): float
    {
        if (! $partner->isTourismCompany()) {
            return 0.0;
        }

        return (float) VisaRequest::query()
            ->where('partner_id', $partner->id)
            ->whereBetween('created_at', [$from, $to])
            ->whereNotIn('status', [VisaRequestStatus::Rejected->value])
            ->sum('commission_amount');
    }

    private function countVisas(Partner $partner, Carbon $from, Carbon $to): int
    {
        if (! $partner->isTourismCompany()) {
            return 0;
        }

        return (int) VisaRequest::query()
            ->where('partner_id', $partner->id)
            ->whereBetween('created_at', [$from, $to])
            ->count();
    }

    private function sumFlights(Partner $partner, Carbon $from, Carbon $to): float
    {
        if (! $partner->isTourismCompany()) {
            return 0.0;
        }

        return (float) FlightBooking::query()
            ->where('partner_id', $partner->id)
            ->whereBetween('created_at', [$from, $to])
            ->whereNotIn('status', ['cancelled', 'refunded', 'failed'])
            ->sum('amount');
    }

    private function sumFlightsCommission(Partner $partner, Carbon $from, Carbon $to): float
    {
        if (! $partner->isTourismCompany()) {
            return 0.0;
        }

        return (float) FlightBooking::query()
            ->where('partner_id', $partner->id)
            ->whereBetween('created_at', [$from, $to])
            ->whereNotIn('status', ['cancelled', 'refunded', 'failed'])
            ->sum('commission_amount');
    }

    private function countFlights(Partner $partner, Carbon $from, Carbon $to): int
    {
        if (! $partner->isTourismCompany()) {
            return 0;
        }

        return (int) FlightBooking::query()
            ->where('partner_id', $partner->id)
            ->whereBetween('created_at', [$from, $to])
            ->whereNotIn('status', ['cancelled', 'refunded', 'failed'])
            ->count();
    }

    // -------- مساعدات --------

    private function breakdownItem(string $label, float $gross, float $commission, int $count): array
    {
        return [
            'label' => $label,
            'gross' => round($gross, 2),
            'platform_commission' => round($commission, 2),
            'net' => round($gross - $commission, 2),
            'count' => $count,
        ];
    }

    private function formatPayout(PartnerPayout $p): array
    {
        return [
            'id' => $p->id,
            'reference' => $p->reference,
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
            'notes' => $p->notes,
            'created_at' => $p->created_at?->toIso8601String(),
        ];
    }

    private function payoutStatusLabel(string $status): string
    {
        return match ($status) {
            'pending' => 'بانتظار التحويل',
            'paid' => 'تم التحويل',
            'cancelled' => 'ملغي',
            default => $status,
        };
    }

    private function delta(float|int $now, float|int $prev): ?float
    {
        if ($prev == 0) {
            return null;
        }

        return round(($now - $prev) / $prev * 100, 1);
    }
}