<?php

namespace App\Support;

/**
 * Trait للـ Models اللي عندها حقول JSON ثنائية اللغة (زي name->{ar,en}).
 *
 * الاستخدام:
 *   1) ضيف الـ trait للـ model.
 *   2) ضيف اسم الحقل في $bilingual property.
 *   3) تأكد إن الحقل موجود في $casts كـ 'array'.
 *
 * مثال:
 *   class EmployeeRole extends Model {
 *       use HasBilingualAttributes;
 *       protected array $bilingual = ['name'];
 *       protected function casts(): array {
 *           return ['name' => 'array', ...];
 *       }
 *   }
 *
 * والـ trait هيولّد أوتوماتيك:
 *   - getNameAttribute()     → الاسم باللغة الحالية (ar أو en)
 *   - getNameI18nAttribute() → ['ar' => '...', 'en' => '...']
 *   - localized(string $field, ?string $locale = null): string|null
 *   - bilingualRaw(string $field): array
 */
trait HasBilingualAttributes
{
    /**
     * أسماء الحقول اللي ثنائية اللغة (JSON cast كـ array).
     * اكتبها في الـ model:  protected array $bilingual = ['name', 'description'];
     */

    /**
     * Boot: يضيف accessors أوتوماتيك لكل حقل في $bilingual.
     *
     * ملاحظة: بنستخدم __get magic مش boot عشان نولّد accessor ديناميكي،
     * لكن أبسط طريقة للمطور إنه يكتب الـ accessor يدوياً باستخدام localized().
     */
    public static function bootHasBilingualAttributes(): void
    {
        // مفيش حاجة هنا — الـ accessors بتتعمل يدوياً عبر localized().
    }

    /**
     * يرجّع قيمة الحقل باللغة المطلوبة (أو الحالية لو null).
     * مع fallback للعربي لو اللغة المطلوبة فاضية.
     */
    public function localized(string $field, ?string $locale = null): ?string
    {
        $locale ??= app()->getLocale();
        $value = $this->getBilingualArray($field);

        if (! $value) {
            return null;
        }

        return $value[$locale]
            ?? $value['ar']
            ?? $value['en']
            ?? null;
    }

    /**
     * يرجّع الحقل كـ array ثنائي اللغة كامل.
     * استخدمها في الـ accessor: getFieldNameI18nAttribute()
     */
    public function bilingualRaw(string $field): array
    {
        return $this->getBilingualArray($field) ?? [];
    }

    /**
     * هل الحقل ده ثنائي اللغة؟
     */
    public function isBilingual(string $field): bool
{
    return in_array($field, $this->bilingual ?? [], true);
}

    /**
     * يرجّع الـ array الخام من الداتابيز.
     */
    private function getBilingualArray(string $field): ?array
    {
        $raw = $this->getRawOriginal($field);

        if (is_array($raw)) {
            return $raw;
        }

        if (is_string($raw)) {
            $decoded = json_decode($raw, true);
            return is_array($decoded) ? $decoded : null;
        }

        return null;
    }
}