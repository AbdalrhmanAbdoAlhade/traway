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
            ->when($filters['q'] ?? null, fn ($q, $s) => $q->where('title', 'like', "%{$s}%")->orWhere('destination', 'like', "%{$s}%"))
            ->when($filters['service'] ?? null, fn ($q, $s) => $q->where('service', $s))
            ->when($filters['active'] ?? null, fn ($q, $a) => $q->where('is_active', $a === 'true'))
            ->latest()
            ->paginate($filters['per_page'] ?? 12)
            ->through(fn (Promotion $p) => $this->formatPromotion($p));
    }

    public function createPromotion(array $data): Promotion
    {
        return Promotion::create($data);
    }

    public function updatePromotion(Promotion $promotion, array $data): Promotion
    {
        $promotion->update($data);

        return $promotion->fresh();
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
            'service' => $p->service,
            'destination' => $p->destination,
            'discount_percent' => $p->discount_percent,
            'image_path' => $p->image_path,
            'is_featured' => $p->is_featured,
            'is_active' => $p->is_active,
            'is_live' => $p->isLive(),
            'starts_at' => $p->starts_at?->toDateString(),
            'ends_at' => $p->ends_at?->toDateString(),
            'created_at' => $p->created_at?->toIso8601String(),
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
