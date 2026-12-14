<?php

namespace App\Services\Customer;

use App\Enums\FavoriteType;
use App\Models\Customer;
use App\Models\Favorite;
use App\Models\HotelProfile;
use App\Models\Trip;
use App\Models\VisaCountry;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Validation\ValidationException;

/**
 * إدارة المفضّلة لدى العميل (polymorphic على Trip/HotelProfile/VisaCountry).
 *  - toggle: يضيف إن لم يكن موجود، ويحذف إن كان موجودًا.
 *  - list: قائمة المفضّلة مع تفاصيل الكيان المرتبط.
 */
class CustomerFavoriteService
{
    /** إضافة/إزالة (toggle) من المفضّلة */
    public function toggle(Customer $customer, FavoriteType $type, int $id, ?string $note = null): array
    {
        $modelClass = $type->modelClass();
        $exists = $modelClass::whereKey($id)->exists();

        if (! $exists) {
            throw new ModelNotFoundException(__('messages.favorite_target_not_found'));
        }

        $fav = $customer->favorites()
            ->where('favoritable_type', $modelClass)
            ->where('favoritable_id', $id)
            ->first();

        if ($fav) {
            $fav->delete();

            return ['is_favorite' => false, 'favorite' => null];
        }

        $fav = $customer->favorites()->create([
            'favoritable_type' => $modelClass,
            'favoritable_id'   => $id,
            'favorite_type'    => $type->value,
            'note'             => $note,
        ]);

        return ['is_favorite' => true, 'favorite' => $this->format($fav->fresh())];
    }

    /** إضافة مباشرة (error لو مكرر) */
    public function add(Customer $customer, FavoriteType $type, int $id, ?string $note = null): Favorite
    {
        $modelClass = $type->modelClass();
        if (! $modelClass::whereKey($id)->exists()) {
            throw new ModelNotFoundException(__('messages.favorite_target_not_found'));
        }

        $exists = $customer->favorites()
            ->where('favoritable_type', $modelClass)
            ->where('favoritable_id', $id)
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                'favorite' => [__('messages.favorite_already_exists')],
            ]);
        }

        return $customer->favorites()->create([
            'favoritable_type' => $modelClass,
            'favoritable_id'   => $id,
            'favorite_type'    => $type->value,
            'note'             => $note,
        ])->fresh();
    }

    public function remove(Customer $customer, int $favoriteId): bool
    {
        $fav = $customer->favorites()->find($favoriteId);
        if (! $fav) {
            throw new ModelNotFoundException(__('messages.favorite_not_found'));
        }

        return $fav->delete();
    }

    /** إزالة بالكيان مباشرة (type+id) */
    public function removeByTarget(Customer $customer, FavoriteType $type, int $id): bool
    {
        return (bool) $customer->favorites()
            ->where('favoritable_type', $type->modelClass())
            ->where('favoritable_id', $id)
            ->delete();
    }

    /** مسح كل المفضّلة */
    public function clear(Customer $customer): int
    {
        return $customer->favorites()->delete();
    }

    public function list(Customer $customer, array $filters = []): LengthAwarePaginator
    {
        $type = $filters['type'] ?? null;
        $typeEnum = $type ? FavoriteType::tryFrom($type) : null;

        return $customer->favorites()
            ->with('favoritable')
            ->when($typeEnum, fn ($q) => $q->where('favorite_type', $typeEnum->value))
            ->latest()
            ->paginate($filters['per_page'] ?? 20)
            ->through(fn (Favorite $f) => $this->format($f));
    }

    /** هل الكيان مفضّل لدى العميل؟ */
    public function isFavorite(Customer $customer, FavoriteType $type, int $id): bool
    {
        return $customer->favorites()
            ->where('favoritable_type', $type->modelClass())
            ->where('favoritable_id', $id)
            ->exists();
    }

    /** قائمة معرّفات المفضّلة من نوع معيّن (لعرض زر القلب في قائمة الرحلات/الفنادق) */
    public function ids(Customer $customer, FavoriteType $type): array
    {
        return $customer->favorites()
            ->where('favoritable_type', $type->modelClass())
            ->pluck('favoritable_id')
            ->all();
    }

    public function format(Favorite $f): array
    {
        $type = FavoriteType::tryFrom($f->favorite_type->value ?? $f->favorite_type);

        $related = null;
        if ($f->relationLoaded('favoritable') && $f->favoritable) {
            $related = $this->formatTarget($f->favoritable, $type);
        }

        return [
            'id'                => $f->id,
            'favorite_type'     => $f->favorite_type->value,
            'favorite_type_label' => $f->favorite_type->label(),
            'favoritable_type'  => $f->favoritable_type,
            'favoritable_id'    => $f->favoritable_id,
            'note'              => $f->note,
            'target'            => $related,
            'created_at'        => $f->created_at?->toIso8601String(),
        ];
    }

    private function formatTarget($target, ?FavoriteType $type): array
    {
        if ($target instanceof Trip) {
            return [
                'title'       => $target->title ?? $target->destination,
                'destination' => $target->destination,
                'price_from'  => (float) ($target->price_from ?? 0),
                'duration'    => $target->duration ?? null,
                'image'       => $target->cover_image ?? null,
                'status'      => $target->status->value ?? null,
            ];
        }

        if ($target instanceof HotelProfile) {
            return [
                'name'    => $target->name,
                'city'    => $target->city,
                'stars'   => $target->stars,
                'image'   => $target->cover_image ?? null,
            ];
        }

        if ($target instanceof VisaCountry) {
            return [
                'name'        => $target->name,
                'flag'        => $target->flag ?? null,
                'visa_types'  => $target->visaTypes()->count() ?? 0,
            ];
        }

        return ['id' => $target->id ?? null];
    }
}
