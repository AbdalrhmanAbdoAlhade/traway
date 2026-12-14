<?php

namespace App\Support;

/**
 * ترجمة الحقول عبر أعمدة منفصلة (name_ar / name_en).
 */
trait HasTranslatableColumns
{
    public function localized(string $field, ?string $locale = null): ?string
    {
        $locale ??= app()->getLocale();
        $map = $this->bilingualMaps[$field] ?? null;

        if (! $map) {
            return $this->rawAttributeValue($field);
        }

        $columns = array_values(array_unique(array_filter([
            $map[$locale] ?? null,
            $map['ar'] ?? null,
            $map['en'] ?? null,
        ])));

        foreach ($columns as $column) {
            $value = $this->rawAttributeValue($column);

            if ($value !== null && $value !== '') {
                return $value;
            }
        }

        return null;
    }

    public static function localizedValue(?string $ar, ?string $en, ?string $locale = null): ?string
    {
        $locale ??= app()->getLocale();

        $preferred = $locale === 'en' ? $en : $ar;

        foreach ([$preferred, $ar, $en] as $value) {
            if ($value !== null && $value !== '') {
                return $value;
            }
        }

        return null;
    }

    public function bilingualRaw(string $field): array
    {
        $map = $this->bilingualMaps[$field] ?? null;

        if (! $map) {
            return [];
        }

        return [
            'ar' => $this->rawAttributeValue($map['ar'] ?? null),
            'en' => $this->rawAttributeValue($map['en'] ?? null),
        ];
    }

    public function isBilingual(string $field): bool
    {
        return isset($this->bilingualMaps[$field]);
    }

    public function getAttribute($key)
    {
        if (isset($this->bilingualMaps[$key])) {
            return $this->localized($key);
        }

        if (str_ends_with($key, '_i18n')) {
            $base = substr($key, 0, -5);
            if (isset($this->bilingualMaps[$base])) {
                return $this->bilingualRaw($base);
            }
        }

        return parent::getAttribute($key);
    }

    /**
     * تجهيز بيانات الحفظ:
     * - العمود القديم (name) يُنسخ إلى name_ar.
     * - العمود القديم يبقى مملوءًا للتوافق.
     * - لا يتم نسخ العربي إلى الإنجليزي.
     */
    public static function normalizeBilingualData(array $data): array
    {
        $model = new static();
        $maps = $model->bilingualMaps ?? [];

        foreach ($maps as $field => $map) {
            $ar = $map['ar'] ?? null;
            $en = $map['en'] ?? null;

            if (! $ar || ! $en) {
                continue;
            }

            $hasLegacy = array_key_exists($field, $data);
            $hasArabic = array_key_exists($ar, $data);

            if (! $hasLegacy && ! $hasArabic) {
                continue;
            }

            if (! $hasArabic) {
                // القيمة القديمة الفارغة لا تمسح ترجمة موجودة.
                if ($data[$field] !== null && $data[$field] !== '') {
                    $data[$ar] = $data[$field];
                }
            } elseif ($data[$ar] !== null && $data[$ar] !== '') {
                // إبقاء العمود القديم متزامنًا مع العربية عند وجود قيمة.
                $data[$field] = $data[$ar];
            }
        }

        return $data;
    }

    private function rawAttributeValue(?string $column): mixed
    {
        if (! $column) {
            return null;
        }

        return $this->attributes[$column] ?? null;
    }
}
