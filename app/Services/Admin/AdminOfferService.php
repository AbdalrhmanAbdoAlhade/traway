<?php

namespace App\Services\Admin;

use App\Models\FeaturedPackage;
use App\Models\PromoCode;
use App\Models\Promotion;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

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
        ->with(['flights:id,name,flight_number', 'hotels:id,name', 'packages:id,name'])
        ->when($filters['q'] ?? null, fn ($q, $s) => $q->where('title', 'like', "%{$s}%")->orWhere('destination', 'like', "%{$s}%"))
        ->when($filters['service'] ?? null, fn ($q, $s) => $q->where('service', $s))
        ->when($filters['active'] ?? null, fn ($q, $a) => $q->where('is_active', $a === 'true'))
        ->when($filters['promotable_type'] ?? null, function ($q, $t) {
            $q->whereHas('promotables', fn ($sub) => $sub->where('promotable_type', $t));
        })
        ->when($filters['promotable_id'] ?? null, function ($q, $id) use ($filters) {
            $q->whereHas('promotables', fn ($sub) => $sub
                ->where('promotable_type', $filters['promotable_type'])
                ->where('promotable_id', $id));
        })
        ->latest()
        ->paginate($filters['per_page'] ?? 12)
        ->through(fn (Promotion $p) => $this->formatPromotion($p));
}

   public function createPromotion(array $data): Promotion
{
    $promotables = array_pull($data, 'promotables', []);   // نشيلهم من create

    $promotion = Promotion::create($data);
    $this->syncPromotables($promotion, $promotables);

    return $promotion->load('flights', 'hotels', 'packages');
}

public function updatePromotion(Promotion $promotion, array $data): Promotion
{
    $promotables = array_pull($data, 'promotables', null);

    $promotion->update($data);

    if ($promotables !== null) {
        $this->syncPromotables($promotion, $promotables);
    }

    return $promotion->fresh()->load('flights', 'hotels', 'packages');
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
    return [
        'id' => $p->id,
        'title' => $p->title,
        'service' => $p->service,                 // لسه مفيد لو العرض "عام" لخدمة
        'destination' => $p->destination,
        'discount_percent' => $p->discount_percent,
        'image_path' => $p->image_path,
        'is_featured' => $p->is_featured,
        'is_active' => $p->is_active,
        'is_live' => $p->isLive(),
        'starts_at' => $p->starts_at?->toDateString(),
        'ends_at' => $p->ends_at?->toDateString(),
        'created_at' => $p->created_at?->toIso8601String(),

        // الكيانات المرتبطة (multiple)
        'flights'  => $p->whenLoaded('flights',  fn () => $p->flights->map(fn ($f) => ['id' => $f->id, 'name' => $f->name ?? $f->flight_number ?? null])),
        'hotels'   => $p->whenLoaded('hotels',   fn () => $p->hotels->map(fn ($h) => ['id' => $h->id, 'name' => $h->name])),
        'packages'  => $p->whenLoaded('packages', fn () => $p->packages->map(fn ($k) => ['id' => $k->id, 'name' => $k->name])),
        'promotables_count' => optional(optional($p->getRelationValue('flights'))->count())->null() ?? 0,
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
 * $items = [
 *   ['type' => 'flight',  'id' => 42],
 *   ['type' => 'hotel',   'id' => 7],
 *   ['type' => 'package', 'id' => 3],
 * ]
 */
private function syncPromotables(Promotion $promotion, ?array $items): void
{
    if ($items === null) {
        return;
    }

    $map = [
        'flight'  => Flight::class,
        'hotel'   => Hotel::class,
        'package' => FeaturedPackage::class,
    ];

    $pivots = collect($items)
        ->filter(fn ($i) => isset($map[$i['type']]) && $i['id'])
        ->map(fn ($i) => [
            'promotion_id'    => $promotion->id,
            'promotable_type' => $i['type'],          // Morph Map alias
            'promotable_id'   => $i['id'],
        ])
        ->unique(fn ($i) => $i['promotable_type'].'-'.$i['promotable_id'])
        ->values();

    // حذف القديم + إدخال الجديد (atomic)
    DB::transaction(function () use ($promotion, $pivots) {
        DB::table('promotables')->where('promotion_id', $promotion->id)->delete();
        DB::table('promotables')->insert($pivots->all());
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
