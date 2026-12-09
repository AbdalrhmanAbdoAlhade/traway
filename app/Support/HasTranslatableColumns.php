<?php

namespace App\Support;

/**
 * Trait للـ Models اللي بتستخدم أعمدة منفصلة للترجمة (name_ar + name_en).
 *
 * الاستخدام:
 *   1) ضيف الـ trait للـ model.
 *   2) عرّف $bilingualMaps — خريطة بين الـ "logical name" والعمودين.
 *
 * مثال:
 *   class Trip extends Model {
 *       use HasTranslatableColumns;
 *
 *       protected array $bilingualMaps = [
 *           'name'        => ['ar' => 'name_ar',        'en' => 'name_en'],
 *           'destination' => ['ar' => 'destination_ar', 'en' => 'destination_en'],
 *           'description' => ['ar' => 'description_ar', 'en' => 'description_en'],
 *       ];
 *   }
 *
 * والـ trait هيولّد أوتوماتيك:
 *   - virtual accessor: $trip->name             → الاسم باللغة الحالية (ar أو en)
 *   - virtual accessor: $trip->name_i18n        → ['ar' => '...', 'en' => '...']
 *   - helper: $trip->localized('name')          → نفس الـ accessor
 *   - helper: $trip->bilingualRaw('name')       → ['ar' => '...', 'en' => '...']
 *
 * مهم: ضيف الأسماء الوهمية (name, destination, ...) في $appends لو عايزها تظهر
 * في toArray() تلقائياً، أو استخدمها في الـ Resource يدوياً.
 */
trait HasTranslatableColumns
{
    /**
     * خريطة الترجمة: 'logical_name' => ['ar' => 'column_ar', 'en' => 'column_en']
     * اكتبها في الـ model.
     */
    protected array $bilingualMaps = [];

    /**
     * يرجّع قيمة الحقل باللغة المطلوبة (أو الحالية لو null).
     * مع fallback للعربي لو الإنجليزي فاضي، والعكس.
     */
    public function localized(string $field, ?string $locale = null): ?string
    {
        $locale ??= app()->getLocale();
        $map = $this->bilingualMaps[$field] ?? null;

        if (! $map) {
            // fallback: لو الحقل مش معرّف في الـ map، نرجّع قيمة العمود العادي
            return $this->{$field};
        }

        $value = $this->{$map[$locale]} ?? null;

        // fallback لو اللغة المطلوبة فاضية
        if ($value === null || $value === '') {
            $value = $this->{$map['ar']} ?? $this->{$map['en']} ?? null;
        }

        return $value;
    }

    /**
     * يرجّع الحقل كـ array ثنائي اللغة كامل.
     */
    public function bilingualRaw(string $field): array
    {
        $map = $this->bilingualMaps[$field] ?? null;

        if (! $map) {
            return [];
        }

        return [
            'ar' => $this->{$map['ar']},
            'en' => $this->{$map['en']},
        ];
    }

    /**
     * هل الحقل ده ثنائي اللغة؟
     */
    public function isBilingual(string $field): bool
    {
        return isset($this->bilingualMaps[$field]);
    }

    /**
     * Magic getter: لو حد طلب name وده في الـ map، نرجّع القيمة باللغة الحالية.
     * كده الكود القديم اللي بيعمل $trip->name هيفضل يشتغل.
     */
    public function getAttribute($key)
    {
        if (isset($this->bilingualMaps[$key])) {
            return $this->localized($key);
        }

        // لو طلب name_i18n، نرجّع الـ array
        if (str_ends_with($key, '_i18n')) {
            $base = substr($key, 0, -5);
            if (isset($this->bilingualMaps[$base])) {
                return $this->bilingualRaw($base);
            }
        }

        return parent::getAttribute($key);
    }
}