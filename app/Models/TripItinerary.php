<?php

namespace App\Models;

use App\Support\HasTranslatableColumns;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TripItinerary extends Model
{
    use HasTranslatableColumns;

    protected $fillable = [
        'trip_id', 'day', 'time',
        'title', 'title_ar', 'title_en',
        'description', 'description_ar', 'description_en',
        'sort_order',
    ];

    protected array $bilingualMaps = [
        'title' => ['ar' => 'title_ar', 'en' => 'title_en'],
        'description' => ['ar' => 'description_ar', 'en' => 'description_en'],
    ];

    protected static function booted(): void
    {
        static::saving(function (self $itinerary) {
            $itinerary->syncLegacyAndArabic();
        });
    }

    /**
     * - لو اتغير العمود القديم بس: ينسخ للعربي.
     * - لو اتغير العربي: العمود القديم يتزامن معاه.
     * - لو العربي فاضي والقديم فيه قيمة: ينسخ للعربي.
     * مفيش نسخ من العربي للإنجليزي أبداً.
     */
    private function syncLegacyAndArabic(): void
    {
        foreach (['title', 'description'] as $field) {
            $ar = $field . '_ar';
            $legacy = $this->attributes[$field] ?? null;
            $arValue = $this->attributes[$ar] ?? null;

            $hasLegacy = $legacy !== null && $legacy !== '';
            $hasArabic = $arValue !== null && $arValue !== '';

            if ($this->isDirty($field) && ! $this->isDirty($ar) && $hasLegacy) {
                $this->attributes[$ar] = $legacy;
            } elseif ($this->isDirty($ar) && $hasArabic) {
                $this->attributes[$field] = $arValue;
            } elseif (! $hasArabic && $hasLegacy) {
                $this->attributes[$ar] = $legacy;
            }
        }
    }

    public function trip(): BelongsTo
    {
        return $this->belongsTo(Trip::class);
    }
}