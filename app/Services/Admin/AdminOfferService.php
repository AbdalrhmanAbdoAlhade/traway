<?php

namespace App\Services\Admin;

use App\Models\EsimPackage;
use App\Models\FeaturedPackage;
use App\Models\HotelProfile;
use App\Models\PromoCode;
use App\Models\Promotion;
use App\Models\Trip;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class AdminOfferService
{
    /** الكروت الأربعة */
    public function stats(): array
    {
        $now = now();

        return [
            'active_promotions' => Promotion::where('is_active', true)
                ->where(function ($q) use ($now) {
                    $q->whereNull('ends_at')->orWhere('ends_at', '>=', $now);
                })->count(),
            'active_codes' => PromoCode::where('is_active', true)
                ->where(function ($q) {
                    $q->whereNull('max_uses')->orWhereColumn('used_count', '<', 'max_uses');
                })->count(),
            'used_this_month' => PromoCode::whereMonth('updated_at', $now->month)
                ->whereYear('updated_at', $now->year)
                ->sum('used_count'),
            'featured_packages' => FeaturedPackage::where('is_active', true)->count(),
        ];
    }

    // -------- العروض --------

    public function promotions(array $filters): LengthAwarePaginator
    {
        return Promotion::query()
            ->with([
                'trips:id,name,destination',
                'hotels:id,name,city',
                'packages:id,name,destination',
                'esims:id,country,data_amount',
            ])
            ->when($filters['q'] ?? null, fn ($q, $s) => $q->where('title', 'like', "%{$s}%")->orWhere('destination', 'like', "%{$s}%"))
            ->when($filters['service'] ?? null, fn ($q, $s) => $q->where('service', $s))
            ->when($filters['active'] ?? null, fn ($q, $a) => $q->where('is_active', $a === 'true'))
            ->when($filters['promotable_type'] ?? null, function ($q, $t) {
                $q->whereExists(function ($sub) use ($t) {
                    $sub->select(DB::raw(1))
                        ->from('promotables')
                        ->whereColumn('promotables.promotion_id', 'promotions.id')
                        ->where('promotables.promotable_type', $t);
                });
            })
            ->when($filters['promotable_id'] ?? null, function ($q, $id) use ($filters) {
                $q->whereExists(function ($sub) use ($filters, $id) {
                    $sub->select(DB::raw(1))
                        ->from('promotables')
                        ->whereColumn('promotables.promotion_id', 'promotions.id')
                        ->where('promotables.promotable_type', $filters['promotable_type'] ?? null)
                        ->where('promotables.promotable_id', $id);
                });
            })
            ->latest()
            ->paginate($filters['per_page'] ?? 12)
            ->through(fn (Promotion $p) => $this->formatPromotion($p));
    }

    public function createPromotion(array $data): Promotion
    {
        $promotables = Arr::pull($data, 'promotables', []);

        $promotion = Promotion::create($data);
        $this->syncPromotables($promotion, $promotables);

        return $promotion->load(['trips', 'hotels', 'packages', 'esims']);
    }

    public function updatePromotion(Promotion $promotion, array $data): Promotion
    {
        $promotables = Arr::pull($data, 'promotables', null);

        $promotion->update($data);

        if ($promotables !== null) {
            $this->syncPromotables($promotion, $promotables);
        }

        return $promotion->fresh()->load(['trips', 'hotels', 'packages', 'esims']);
    }

    public function deletePromotion(Promotion $promotion): void
    {
        $promotion->delete();
    }

    // -------- أكواد الخصم --------

    public function promoCodes(array $filters): LengthAwarePaginator
    {
        return PromoCode::query()
            ->when($filters['q'] ?? null, fn ($q, $s) => $q->where('code', 'like', "%{$s}%"))
            ->when($filters['active'] ?? null, fn ($q, $a) => $q->where('is_active', $a === 'true'))
            ->latest()
            ->paginate($filters['per_page'] ?? 15)
            ->through(fn (PromoCode $c) => $this->formatPromoCode($c));
    }

    public function createPromoCode(array $data): PromoCode
    {
        $data['code'] = strtoupper($data['code']);

        return PromoCode::create($data);
    }

    public function updatePromoCode(PromoCode $code, array $data): PromoCode
    {
        if (isset($data['code'])) {
            $data['code'] = strtoupper($data['code']);
        }
        $code->update($data);

        return $code->fresh();
    }

    public function deletePromoCode(PromoCode $code): void
    {
        $code->delete();
    }

    // -------- الباقات المميزة --------

    public function packages(array $filters): LengthAwarePaginator
    {
        return FeaturedPackage::query()
            ->when($filters['q'] ?? null, fn ($q, $s) => $q->where('name', 'like', "%{$s}%")->orWhere('destination', 'like', "%{$s}%"))
            ->when($filters['active'] ?? null, fn ($q, $a) => $q->where('is_active', $a === 'true'))
            ->orderBy('sort_order')
            ->latest()
            ->paginate($filters['per_page'] ?? 12)
            ->through(fn (FeaturedPackage $p) => $this->formatPackage($p));
    }

    public function createPackage(array $data): FeaturedPackage
    {
        return FeaturedPackage::create($data);
    }

    public function updatePackage(FeaturedPackage $package, array $data): FeaturedPackage
    {
        $package->update($data);

        return $package->fresh();
    }

    public function deletePackage(FeaturedPackage $package): void
    {
        $package->delete();
    }

    // -------- التنسيق --------

    private function formatPromotion(Promotion $p): array
    {
        $trips    = $p->relationLoaded('trips')    ? $p->trips    : collect();
        $hotels   = $p->relationLoaded('hotels')   ? $p->hotels   : collect();
        $packages = $p->relationLoaded('packages') ? $p->packages : collect();
        $esims    = $p->relationLoaded('esims')    ? $p->esims    : collect();

        // قائمة موحّدة: [{type, id, name, ...}] — عشان الـ frontend يفتح الكيان الصح
        $promotables = collect()
            ->merge($trips->map(fn ($t)    => ['type' => 'trip',    'id' => $t->id, 'name' => $t->name, 'destination' => $t->destination]))
            ->merge($hotels->map(fn ($h)   => ['type' => 'hotel',   'id' => $h->id, 'name' => $h->name, 'city' => $h->city]))
            ->merge($packages->map(fn ($k) => ['type' => 'package', 'id' => $k->id, 'name' => $k->name, 'destination' => $k->destination]))
            ->merge($esims->map(fn ($e)    => ['type' => 'esim',    'id' => $e->id, 'name' => $e->country . ' — ' . $e->data_amount]))
            ->values()
            ->all();

        return [
            'id'               => $p->id,
            'title'            => $p->title,
            'service'          => $p->service,
            'destination'      => $p->destination,
            'discount_percent' => $p->discount_percent,
            'image_path'       => $p->image_path,
            'image'            => $p->image_path ? \App\Support\MediaUrl::public($p->image_path) : null,
            'is_featured'      => $p->is_featured,
            'is_active'         => $p->is_active,
            'is_live'           => $p->isLive(),
            'starts_at'         => $p->starts_at?->toDateString(),
            'ends_at'           => $p->ends_at?->toDateString(),
            'created_at'        => $p->created_at?->toIso8601String(),

            // الكيانات المرتبطة (متعددة) — تفصيل لكل نوع
            'trips'    => $trips->map(fn ($t)    => ['id' => $t->id, 'name' => $t->name, 'destination' => $t->destination])->all(),
            'hotels'   => $hotels->map(fn ($h)   => ['id' => $h->id, 'name' => $h->name, 'city' => $h->city])->all(),
            'packages' => $packages->map(fn ($k) => ['id' => $k->id, 'name' => $k->name, 'destination' => $k->destination])->all(),
            'esims'    => $esims->map(fn ($e)    => ['id' => $e->id, 'country' => $e->country, 'data_amount' => $e->data_amount])->all(),

            // قائمة موحّدة عشان الـ frontend يفتح الكيان بسهولة
            'promotables'       => $promotables,
            'promotables_count' => count($promotables),
        ];
    }

    private function formatPromoCode(PromoCode $c): array
    {
        return [
            'id' => $c->id,
            'code' => $c->code,
            'discount_percent' => $c->discount_percent,
            'scope' => $c->scope,
            'scope_label' => $this->scopeLabel($c->scope),
            'applies_to' => $c->applies_to,
            'max_uses' => $c->max_uses,
            'used_count' => $c->used_count,
            'remaining' => $c->max_uses !== null ? max(0, $c->max_uses - $c->used_count) : null,
            'is_active' => $c->is_active,
            'is_valid' => $c->isValid(),
            'starts_at' => $c->starts_at?->toDateString(),
            'ends_at' => $c->ends_at?->toDateString(),
            'created_at' => $c->created_at?->toIso8601String(),
        ];
    }

    private function formatPackage(FeaturedPackage $p): array
    {
        return [
            'id' => $p->id,
            'name' => $p->name,
            'destination' => $p->destination,
            'nights' => $p->nights,
            'price' => (float) $p->price,
            'currency' => $p->currency,
            'image_path' => $p->image_path,
            'includes' => $p->includes ?? [],
            'sort_order' => $p->sort_order,
            'is_active' => $p->is_active,
            'created_at' => $p->created_at?->toIso8601String(),
        ];
    }

    /**
     * مزامنة الكيانات المرتبطة بالعرض.
     *
     * $items = [
     *   ['type' => 'trip',    'id' => 42],
     *   ['type' => 'hotel',   'id' => 7],
     *   ['type' => 'package', 'id' => 3],
     *   ['type' => 'esim',    'id' => 11],
     * ]
     *
     * - null  = لا تغيير (الحفاظ على القائمة الحالية)
     * - []    = حذف كل الكيانات (عرض عام بدون ربط)
     * - [...] = استبدال القائمة الحالية بالكامل
     */
    private function syncPromotables(Promotion $promotion, ?array $items): void
    {
        if ($items === null) {
            return;
        }

        $map = [
            'trip'    => Trip::class,
            'hotel'   => HotelProfile::class,
            'package' => FeaturedPackage::class,
            'esim'    => EsimPackage::class,
        ];

        $pivots = collect($items)
            ->filter(fn ($i) => is_array($i) && isset($map[$i['type'] ?? '']) && ! empty($i['id']))
            ->map(fn ($i) => [
                'promotion_id'    => $promotion->id,
                'promotable_type' => $i['type'],
                'promotable_id'   => (int) $i['id'],
            ])
            ->unique(fn ($i) => $i['promotable_type'].'-'.$i['promotable_id'])
            ->values();

        DB::transaction(function () use ($promotion, $pivots) {
            DB::table('promotables')->where('promotion_id', $promotion->id)->delete();
            if ($pivots->isNotEmpty()) {
                DB::table('promotables')->insert($pivots->all());
            }
        });
    }

    private function scopeLabel(string $scope): string
    {
        return match ($scope) {
            'first_booking' => 'أول حجز فقط',
            'all' => 'كل الحجوزات',
            'specific_service' => 'خدمة محددة',
            default => $scope,
        };
    }
}
