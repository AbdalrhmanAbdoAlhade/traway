<?php

namespace App\Support;

class Text
{
    /**
     * Resolve a translated JSON value for the current locale.
     *
     * @param  array<string, string>|string|null  $value
     */
    public static function label(array|string|null $value, ?string $locale = null): ?string
    {
        if (is_string($value)) {
            return $value;
        }

        if (! is_array($value) || $value === []) {
            return null;
        }

        $locale ??= app()->getLocale();

        return $value[$locale]
            ?? $value['en']
            ?? $value['ar']
            ?? (reset($value) ?: null);
    }
}
