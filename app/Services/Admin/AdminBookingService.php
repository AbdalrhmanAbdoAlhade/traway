<?php

namespace App\Services\Admin;

use App\Enums\ServiceType;
use App\Models\Booking;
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

        $collect(ServiceType::Flight, FlightBooking::query()->when($q, fn ($w, $s) => $w->where('client_name|pnr', 'like', "%{$s}%")), fn ($b) => [
            'service' => 'flight', 'reference' => $b->pnr, 'client_name' => $b->client_name,
            'service_label' => $b->serviceLabel(), 'partner_name' => $b->partner?->name,
            'amount' => (float) $b->amount, 'status' => $b->status->value, 'status_label' => $b->status->label(),
            'created_at' => $b->created_at->toIso8601String(),
        ]);

        $collect(ServiceType::Hotel, HotelBooking::query()->when($q, fn ($w, $s) => $w->where('guest_name|reference', 'like', "%{$s}%")), fn ($b) => [
            'service' => 'hotel', 'reference' => $b->reference, 'client_name' => $b->guest_name,
            'service_label' => "فندق · {$b->roomType?->name} · {$b->nights} ليالي", 'partner_name' => $b->partner?->name,
            'amount' => (float) $b->total_amount, 'status' => $b->status->value,
            'status_label' => match ($b->status->value) { 'checked_in' => 'مقيم', 'checked_out' => 'مقفلة', default => $b->status->label() },
            'created_at' => $b->created_at->toIso8601String(),
        ]);

        $collect(ServiceType::Trip, Booking::query()->when($q, fn ($w, $s) => $w->where('client_name|reference', 'like', "%{$s}%")), fn ($b) => [
            'service' => 'trip', 'reference' => $b->reference, 'client_name' => $b->client_name,
            'service_label' => "رحلة · {$b->trip?->name}", 'partner_name' => $b->partner?->name,
            'amount' => (float) $b->total_amount, 'status' => $b->status->value, 'status_label' => $b->status->label(),
            'created_at' => $b->created_at->toIso8601String(),
        ]);

        $collect(ServiceType::Visa, VisaRequest::query()->with('type:id,name')->when($q, fn ($w, $s) => $w->where('client_name|reference', 'like', "%{$s}%")), fn ($b) => [
            'service' => 'visa', 'reference' => $b->reference, 'client_name' => $b->client_name,
            'service_label' => "تأشيرة · {$b->type?->name}", 'partner_name' => $b->partner?->name,
            'amount' => (float) $b->amount, 'status' => $b->status->value, 'status_label' => $b->status->label(),
            'created_at' => $b->created_at->toIso8601String(),
        ]);

        $collect(ServiceType::Esim, EsimOrder::query()->with('package:id,country,data_amount')->when($q, fn ($w, $s) => $w->where('client_name|reference', 'like', "%{$s}%")), fn ($b) => [
            'service' => 'esim', 'reference' => $b->reference, 'client_name' => $b->client_name,
            'service_label' => $b->serviceLabel(), 'partner_name' => null,
            'amount' => (float) $b->amount, 'status' => $b->status->value, 'status_label' => $b->status->label(),
            'created_at' => $b->created_at->toIso8601String(),
        ]);

        usort($rows, fn ($a, $b) => $b['created_at'] <=> $a['created_at']);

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
