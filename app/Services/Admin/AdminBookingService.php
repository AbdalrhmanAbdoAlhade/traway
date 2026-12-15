<?php

namespace App\Services\Admin;

use App\Enums\ServiceType;
use App\Models\Booking;
use App\Models\Customer;
use App\Models\EsimOrder;
use App\Models\FlightBooking;
use App\Models\HotelBooking;
use App\Models\VisaRequest;

class AdminBookingService
{
    /** كل الحجوزات — التبويبات + الجدول الموحّد */
    public function all(array $filters): array
    {
        $q = $filters['q'] ?? null;
        $rows = [];
        $counts = ['all' => 0] + array_fill_keys(array_column(ServiceType::cases(), 'value'), 0);

        // بحث في أكثر من عمود (بدل الصيغة الغلط 'a|b')
        $search = fn ($query, array $columns, string $s) => $query->where(function ($w) use ($columns, $s) {
            foreach ($columns as $i => $column) {
                $i === 0
                    ? $w->where($column, 'like', "%{$s}%")
                    : $w->orWhere($column, 'like', "%{$s}%");
            }
        });

        $collect = function (ServiceType $type, $query, callable $mapper) use (&$rows, &$counts, $filters) {
            $items = $query->get();
            $counts[$type->value] += $items->count();
            $counts['all'] += $items->count();

            if (($filters['type'] ?? null) && $filters['type'] !== $type->value) {
                return;
            }

            foreach ($items as $item) {
                $rows[] = $mapper($item);
            }
        };

        $collect(
            ServiceType::Flight,
            FlightBooking::query()->with('partner:id,name,name_ar,name_en')
                ->when($q, fn ($w, $s) => $search($w, ['client_name', 'pnr'], $s)),
            fn ($b) => [
                'service' => 'flight', 'id' => $b->id, 'reference' => $b->pnr,
                'customer_id' => $b->getAttribute('customer_id'),
                'client_name' => $b->client_name,
                'service_label' => $b->serviceLabel(), 'partner_name' => $b->partner?->name,
                'amount' => (float) $b->amount, 'status' => $b->status->value, 'status_label' => $b->status->label(),
                'created_at' => $b->created_at->toIso8601String(),
            ]
        );

        $collect(
            ServiceType::Hotel,
            HotelBooking::query()->with(['partner:id,name,name_ar,name_en', 'roomType:id,name,name_ar,name_en'])
                ->when($q, fn ($w, $s) => $search($w, ['guest_name', 'reference'], $s)),
            fn ($b) => [
                'service' => 'hotel', 'id' => $b->id, 'reference' => $b->reference,
                'customer_id' => $b->getAttribute('customer_id'),
                'client_name' => $b->guest_name,
                'service_label' => "فندق · {$b->roomType?->name} · {$b->nights} ليالي", 'partner_name' => $b->partner?->name,
                'amount' => (float) $b->total_amount, 'status' => $b->status->value,
                'status_label' => match ($b->status->value) { 'checked_in' => 'مقيم', 'checked_out' => 'مقفلة', default => $b->status->label() },
                'created_at' => $b->created_at->toIso8601String(),
            ]
        );

        $collect(
            ServiceType::Trip,
            Booking::query()->with(['partner:id,name,name_ar,name_en', 'trip:id,name,name_ar,name_en'])
                ->when($q, fn ($w, $s) => $search($w, ['client_name', 'reference'], $s)),
            fn ($b) => [
                'service' => 'trip', 'id' => $b->id, 'reference' => $b->reference,
                'customer_id' => $b->customer_id,
                'client_name' => $b->client_name,
                'service_label' => "رحلة · {$b->trip?->name}", 'partner_name' => $b->partner?->name,
                'amount' => (float) $b->total_amount, 'status' => $b->status->value, 'status_label' => $b->status->label(),
                'created_at' => $b->created_at->toIso8601String(),
            ]
        );

        $collect(
            ServiceType::Visa,
            VisaRequest::query()->with(['type:id,name,name_ar,name_en', 'partner:id,name,name_ar,name_en'])
                ->when($q, fn ($w, $s) => $search($w, ['client_name', 'reference'], $s)),
            fn ($b) => [
                'service' => 'visa', 'id' => $b->id, 'reference' => $b->reference,
                'customer_id' => $b->customer_id,
                'client_name' => $b->client_name,
                'service_label' => "تأشيرة · {$b->type?->name}", 'partner_name' => $b->partner?->name,
                'amount' => (float) $b->amount, 'status' => $b->status->value, 'status_label' => $b->status->label(),
                'created_at' => $b->created_at->toIso8601String(),
            ]
        );

        $collect(
            ServiceType::Esim,
            EsimOrder::query()->with('package:id,country,data_amount')
                ->when($q, fn ($w, $s) => $search($w, ['client_name', 'reference'], $s)),
            fn ($b) => [
                'service' => 'esim', 'id' => $b->id, 'reference' => $b->reference,
                'customer_id' => $b->customer_id,
                'client_name' => $b->client_name,
                'service_label' => $b->serviceLabel(), 'partner_name' => null,
                'amount' => (float) $b->amount, 'status' => $b->status->value, 'status_label' => $b->status->label(),
                'created_at' => $b->created_at->toIso8601String(),
            ]
        );

        usort($rows, fn ($a, $b) => $b['created_at'] <=> $a['created_at']);

        // كائن العميل لكل صف (استعلام واحد، بدون N+1)
        $customers = Customer::query()
            ->whereIn('id', collect($rows)->pluck('customer_id')->filter()->unique())
            ->get(['id', 'name'])
            ->keyBy('id');

        $rows = array_map(function (array $row) use ($customers) {
            $customer = $row['customer_id'] ? $customers->get($row['customer_id']) : null;
            $row['customer'] = $customer ? ['id' => $customer->id, 'name' => $customer->name] : null;

            return $row;
        }, $rows);

        return ['counts' => $counts, 'rows' => $rows];
    }

    /** CSV للتصدير */
    public function toCsv(array $rows): string
    {
        $head = ['رقم الحجز', 'العميل', 'الخدمة', 'الشريك', 'المبلغ', 'الحالة'];
        $lines = [implode(',', $head)];

        foreach ($rows as $r) {
            $lines[] = implode(',', array_map(fn ($v) => '"' . str_replace('"', '""', (string) $v) . '"', [
                $r['reference'], $r['client_name'], $r['service_label'], $r['partner_name'] ?? '—', $r['amount'], $r['status_label'],
            ]));
        }

        return implode("\n", $lines);
    }
}