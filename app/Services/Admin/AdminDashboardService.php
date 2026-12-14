<?php

namespace App\Services\Admin;

use App\Enums\BookingSource;
use App\Enums\HotelBookingStatus;
use App\Enums\ServiceType;
use App\Models\Booking;
use App\Models\FlightBooking;
use App\Models\HotelBooking;
use App\Models\EsimOrder;
use App\Models\Partner;
use App\Models\PartnerRequest;
use App\Models\Trip;
use App\Models\VisaRequest;
use Illuminate\Support\Carbon;

class AdminDashboardService
{
    /** الكروت الأربعة + المقارنة بالشهر الماضي */
    public function stats(): array
    {
        $now = now();
        $from = $now->copy()->startOfMonth();
        $prevFrom = $now->copy()->subMonthNoOverflow()->startOfMonth();
        $prevTo = $now->copy()->subMonthNoOverflow()->endOfMonth();

        $sales = $this->totalSales($from, $now);
        $salesPrev = $this->totalSales($prevFrom, $prevTo);

        $bookings = $this->totalBookings($from, $now);
        $bookingsPrev = $this->totalBookings($prevFrom, $prevTo);

        $visas = VisaRequest::query()->whereBetween('created_at', [$from, $now])->count();
        $visasPrev = VisaRequest::query()->whereBetween('created_at', [$prevFrom, $prevTo])->count();

        $esims = EsimOrder::query()->whereBetween('created_at', [$from, $now])->count();
        $esimsPrev = EsimOrder::query()->whereBetween('created_at', [$prevFrom, $prevTo])->count();

        return [
            'total_sales' => ['value' => $sales, 'change' => $this->delta($sales, $salesPrev)],
            'bookings' => ['value' => $bookings, 'change' => $this->delta($bookings, $bookingsPrev)],
            'visa_requests' => ['value' => $visas, 'change' => $this->delta($visas, $visasPrev)],
            'esim_sales' => ['value' => $esims, 'change' => $this->delta($esims, $esimsPrev)],
        ];
    }

    /** المبيعات الشهرية (ألف $) — 12 شهر لكل خدمة */
    public function monthlySales(): array
    {
        $months = [];
        for ($i = 11; $i >= 0; $i--) {
            $start = now()->startOfMonth()->subMonthsNoOverflow($i);
            $end = $start->copy()->endOfMonth();

            $months[] = [
                'month' => $start->locale('ar')->shortMonthName,
                'year' => $start->year,
                'services' => [
                    'flight' => $this->salesOf(FlightBooking::query()->whereBetween('created_at', [$start, $end])->whereNotIn('status', ['cancelled', 'refunded']), 'amount'),
                    'hotel' => $this->salesOf(HotelBooking::query()->whereBetween('created_at', [$start, $end])->whereIn('status', ['confirmed', 'checked_in', 'checked_out']), 'total_amount'),
                    'trip' => $this->salesOf(Booking::query()->whereBetween('created_at', [$start, $end])->where('status', 'confirmed'), 'total_amount'),
                    'visa' => $this->salesOf(VisaRequest::query()->whereBetween('created_at', [$start, $end])->whereNotNull('amount'), 'amount'),
                    'esim' => $this->salesOf(EsimOrder::query()->whereBetween('created_at', [$start, $end])->whereNotIn('status', ['refunded']), 'amount'),
                ],
            ];
        }

        return $months;
    }

    /** توزيع المبيعات حسب الخدمة — نفس النسب في الـ donut */
    public function serviceDistribution(): array
    {
        $from = now()->startOfMonth();

        $totals = [
            ServiceType::Flight->value => $this->salesOf(FlightBooking::query()->where('created_at', '>=', $from)->whereNotIn('status', ['cancelled', 'refunded']), 'amount'),
            ServiceType::Hotel->value => $this->salesOf(HotelBooking::query()->where('created_at', '>=', $from)->whereIn('status', ['confirmed', 'checked_in', 'checked_out']), 'total_amount'),
            ServiceType::Trip->value => $this->salesOf(Booking::query()->where('created_at', '>=', $from)->where('status', 'confirmed'), 'total_amount'),
            ServiceType::Visa->value => $this->salesOf(VisaRequest::query()->where('created_at', '>=', $from)->whereNotNull('amount'), 'amount'),
            ServiceType::Esim->value => $this->salesOf(EsimOrder::query()->where('created_at', '>=', $from)->whereNotIn('status', ['refunded']), 'amount'),
        ];

        $sum = array_sum($totals) ?: 1;

        return collect($totals)
            ->map(fn ($v, $k) => [
                'service' => $k,
                'label' => ServiceType::from($k)->label(),
                'amount' => $v,
                'percent' => (int) round($v / $sum * 100),
            ])
            ->sortByDesc('amount')
            ->values()
            ->all();
    }

    /** عمولة المنصة هذا الشهر */
    public function commissionThisMonth(): float
    {
        $from = now()->startOfMonth();

        return round(
            FlightBooking::query()->where('created_at', '>=', $from)->whereNotIn('status', ['cancelled', 'refunded'])->sum('commission_amount')
            + HotelBooking::query()->where('created_at', '>=', $from)->whereIn('status', ['confirmed', 'checked_in', 'checked_out'])->sum('commission_amount')
            + Booking::query()->where('created_at', '>=', $from)->where('status', 'confirmed')->sum('commission_amount')
            + VisaRequest::query()->where('created_at', '>=', $from)->sum('commission_amount')
            + EsimOrder::query()->where('created_at', '>=', $from)->whereNotIn('status', ['refunded'])->sum('commission_amount'),
            2
        );
    }

    /** بانتظار موافقتك — طلبات انضمام + مراجعات رحلات + مستندات منتهية */
    public function pendingApprovals(): array
    {
        $items = [];

        foreach (PartnerRequest::query()->where('status', 'pending')->with('partner:id,name,name_ar,name_en')->latest()->get() as $req) {
            $items[] = [
                'type' => 'partner_request',
                'label' => 'طلب انضمام',
                'title' => $req->business_name,
                'subtitle' => ($req->type->value === 'hotel' ? 'فندق' : 'شركة سياحة') . ' · ' . $req->city,
                'action' => "admin/partner-requests/{$req->id}",
            ];
        }

        foreach (Trip::query()->where('status', 'pending_review')->with('partner:id,name,name_ar,name_en')->latest()->get() as $trip) {
            $items[] = [
                'type' => 'trip_review',
                'label' => 'مراجعة رحلة',
                'title' => $trip->partner?->name,
                'subtitle' => $trip->name,
                'action' => "admin/trips/{$trip->id}",
            ];
        }

        foreach (Partner::query()->with('documents')->get()->filter(fn ($p) => $p->hasExpiredDocuments()) as $partner) {
            $items[] = [
                'type' => 'expired_document',
                'label' => 'مستند منتهي',
                'title' => $partner->name,
                'subtitle' => 'مطلوب تحديث المستندات',
                'action' => "admin/partners/{$partner->id}",
            ];
        }

        return $items;
    }

 
      /** أحدث الحجوزات — الجدول السفلي */
    public function latestBookings(int $limit = 8): array
    {
        $rows = [];

        foreach (FlightBooking::query()->with('partner:id,name,name_ar,name_en')->latest()->take($limit)->get() as $b) {
            $rows[] = $this->row(ServiceType::Flight, $b->pnr, $b->client_name, $b->serviceLabel(), $b->partner?->name, (float) $b->amount, $b->status->value, $b->created_at);
        }

        foreach (HotelBooking::query()->with(['partner:id,name,name_ar,name_en', 'roomType:id,name,name_ar,name_en'])->latest()->take($limit)->get() as $b) {
            $rows[] = $this->row(ServiceType::Hotel, $b->reference, $b->guest_name, "فندق · {$b->roomType?->name}", $b->partner?->name, (float) $b->total_amount, $b->status->value, $b->created_at);
        }

        foreach (Booking::query()->with(['partner:id,name,name_ar,name_en', 'trip:id,destination,destination_ar,destination_en'])->latest()->take($limit)->get() as $b) {
            $rows[] = $this->row(ServiceType::Trip, $b->reference, $b->client_name, "رحلة · {$b->trip?->destination}", $b->partner?->name, (float) $b->total_amount, $b->status->value, $b->created_at);
        }

        foreach (VisaRequest::query()->with(['partner:id,name,name_ar,name_en', 'type:id,name,name_ar,name_en'])->latest()->take($limit)->get() as $b) {
            $rows[] = $this->row(ServiceType::Visa, $b->reference, $b->client_name, "تأشيرة · {$b->type?->name}", $b->partner?->name, (float) $b->amount, $b->status->value, $b->created_at);
        }

        foreach (EsimOrder::query()->with('package')->latest()->take($limit)->get() as $b) {
            $rows[] = $this->row(ServiceType::Esim, $b->reference, $b->client_name, $b->serviceLabel(), null, (float) $b->amount, $b->status->value, $b->created_at);
        }

        usort($rows, fn ($a, $b) => $b['created_at'] <=> $a['created_at']);

        return array_slice($rows, 0, $limit);
    }

    private function row(ServiceType $service, string $ref, string $client, string $label, ?string $partner, float $amount, string $status, Carbon $at): array
    {
        return [
            'service' => $service->value,
            'reference' => $ref,
            'client_name' => $client,
            'service_label' => $label,
            'partner_name' => $partner,
            'amount' => $amount,
            'status' => $status,
            'created_at' => $at->toIso8601String(),
        ];
    }

    private function totalSales(Carbon $from, Carbon $to): float
    {
        return round(
            $this->salesOf(FlightBooking::query()->whereBetween('created_at', [$from, $to])->whereNotIn('status', ['cancelled', 'refunded']), 'amount')
            + $this->salesOf(HotelBooking::query()->whereBetween('created_at', [$from, $to])->whereIn('status', ['confirmed', 'checked_in', 'checked_out']), 'total_amount')
            + $this->salesOf(Booking::query()->whereBetween('created_at', [$from, $to])->where('status', 'confirmed'), 'total_amount')
            + $this->salesOf(VisaRequest::query()->whereBetween('created_at', [$from, $to]), 'amount')
            + $this->salesOf(EsimOrder::query()->whereBetween('created_at', [$from, $to])->whereNotIn('status', ['refunded']), 'amount'),
            2
        );
    }

    private function totalBookings(Carbon $from, Carbon $to): int
    {
        return FlightBooking::query()->whereBetween('created_at', [$from, $to])->count()
            + HotelBooking::query()->whereBetween('created_at', [$from, $to])->count()
            + Booking::query()->whereBetween('created_at', [$from, $to])->count()
            + VisaRequest::query()->whereBetween('created_at', [$from, $to])->count()
            + EsimOrder::query()->whereBetween('created_at', [$from, $to])->count();
    }

    private function salesOf($query, string $column): float
    {
        return (float) $query->sum($column);
    }

    private function delta(float $now, float $prev): ?float
    {
        return $prev > 0 ? round(($now - $prev) / $prev * 100, 1) : null;
    }
}
