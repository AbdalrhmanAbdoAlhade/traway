<?php

namespace App\Support;

trait HasTranslatableColumns
{
    public function localized(string $field, ?string $locale = null): ?string
    {
        $locale ??= app()->getLocale();
        $map = $this->bilingualMaps[$field] ?? null;

        if (! $map) {
            return $this->{$field};
        }

        $value = $this->{$map[$locale]} ?? null;

        if ($value === null || $value === '') {
            $value = $this->{$map['ar']} ?? $this->{$map['en']} ?? null;
        }

        return $value;
    }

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
}
