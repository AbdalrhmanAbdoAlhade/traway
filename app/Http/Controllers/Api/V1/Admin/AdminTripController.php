<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Enums\TripStatus;
use App\Http\Controllers\Controller;
use App\Models\Trip;
use App\Support\MediaUrl;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdminTripController extends Controller
{
    /** قائمة كل الرحلات مع فلتر الحالة (status=pending_review للرحلات بانتظار المراجعة) */
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'status'     => ['nullable', Rule::enum(TripStatus::class)],
            'partner_id' => ['nullable', 'integer', 'exists:partners,id'],
            'q'          => ['nullable', 'string', 'max:100'],
            'per_page'   => ['nullable', 'integer', 'min:5', 'max:50'],
        ]);

        $trips = Trip::query()
            ->with([
                'partner:id,name,name_ar,name_en',
                'images' => fn ($q) => $q->orderByDesc('is_cover')->orderBy('sort_order')->limit(1),
            ])
            ->withCount('departures')
            ->when($filters['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->when($filters['partner_id'] ?? null, fn ($q, $p) => $q->where('partner_id', $p))
            ->when($filters['q'] ?? null, function ($q, $s) {
                $q->where(function ($w) use ($s) {
                    $w->where('name_ar', 'like', "%{$s}%")
                        ->orWhere('name_en', 'like', "%{$s}%")
                        ->orWhere('destination_ar', 'like', "%{$s}%")
                        ->orWhere('destination_en', 'like', "%{$s}%");
                });
            })
            ->orderByRaw("status = ? desc", [TripStatus::PendingReview->value])
            ->latest('updated_at')
            ->paginate($filters['per_page'] ?? 15)
            ->through(fn (Trip $t) => $this->formatListItem($t));

        return response()->json([
            'counts' => $this->counts(),
            'data'   => $trips,
        ]);
    }

    /** تفاصيل رحلة كاملة قبل الموافقة */
    public function show(Trip $trip): JsonResponse
    {
        $trip->load(['partner:id,name,name_ar,name_en,city,city_ar,city_en', 'images', 'departures', 'itineraries']);

        return response()->json(['data' => $this->formatDetail($trip)]);
    }

    private function counts(): array
    {
        $byStatus = Trip::query()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $counts = ['all' => (int) $byStatus->sum()];

        foreach (TripStatus::cases() as $case) {
            $counts[$case->value] = (int) ($byStatus[$case->value] ?? 0);
        }

        return $counts;
    }

    private function formatListItem(Trip $t): array
    {
        return [
            'id'               => $t->id,
            'name'             => $t->name,
            'destination'      => $t->destination,
            'type'             => ['value' => $t->type->value, 'label' => $t->type->label()],
            'duration'         => $t->duration,
            'adult_price'      => (float) $t->adult_price,
            'child_price'      => $t->child_price !== null ? (float) $t->child_price : null,
            'status'           => ['value' => $t->status->value, 'label' => $t->status->label()],
            'rejection_reason' => $t->rejection_reason,
            'partner'          => $t->partner ? ['id' => $t->partner->id, 'name' => $t->partner->name] : null,
            'cover_image'      => MediaUrl::public($t->images->first()?->path),
            'departures_count' => (int) $t->departures_count,
            'published_at'     => $t->published_at?->toIso8601String(),
            'created_at'       => $t->created_at?->toIso8601String(),
            'updated_at'       => $t->updated_at?->toIso8601String(),
        ];
    }

    private function formatDetail(Trip $t): array
    {
        return [
            'id'               => $t->id,
            'name'             => $t->name,
            'destination'      => $t->destination,
            'type'             => ['value' => $t->type->value, 'label' => $t->type->label()],
            'duration'         => $t->duration,
            'description'      => $t->description,
            'adult_price'      => (float) $t->adult_price,
            'child_price'      => $t->child_price !== null ? (float) $t->child_price : null,
            'max_group_size'   => (int) $t->max_group_size,
            'commission_rate'  => (float) $t->commission_rate,
            'net_price_per_adult' => $t->netPricePerAdult(),
            'inclusions'       => $t->inclusions ?? [],
            'status'           => ['value' => $t->status->value, 'label' => $t->status->label()],
            'rejection_reason' => $t->rejection_reason,
            'published_at'     => $t->published_at?->toIso8601String(),
            'created_at'       => $t->created_at?->toIso8601String(),
            'partner'          => $t->partner ? [
                'id'   => $t->partner->id,
                'name' => $t->partner->name,
                'city' => $t->partner->city,
            ] : null,
            'images'           => $t->images->map(fn ($i) => [
                'id'       => $i->id,
                'url'      => MediaUrl::public($i->path),
                'is_cover' => (bool) $i->is_cover,
            ])->values()->all(),
            'departures'       => $t->departures->map(fn ($d) => [
                'id'          => $d->id,
                'date'        => $d->date?->format('Y-m-d'),
                'time'        => $d->time,
                'location'    => $d->location,
                'seats_total' => (int) $d->seats_total,
                'seats_booked'=> (int) $d->seats_booked,
                'status'      => $d->status,
            ])->values()->all(),
            'itineraries'      => $t->itineraries->map(fn ($it) => [
                'day'         => (int) $it->day,
                'title'       => $it->title,
                'description' => $it->description,
            ])->values()->all(),
        ];
    }
}