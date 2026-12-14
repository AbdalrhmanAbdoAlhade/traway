<?php

namespace App\Support;

use Illuminate\Support\Str;

class MediaUrl
{
    public static function resolve(?string $path): ?string
    {
        if (blank($path)) {
            return null;
        }

        if (Str::startsWith($path, ['http://', 'https://'])) {
            return $path;
        }

        // تنضيف أي بقايا "storage/" مكررة
        return asset('storage/' . ltrim(Str::after($path, 'storage/'), '/'));
    }
      public static function public(?string $path): ?string
    {
        if (blank($path)) {
            return null;
        }

        if (Str::startsWith($path, ['http://', 'https://'])) {
            return $path;
        }

        return \Illuminate\Support\Facades\Storage::disk('public')->url(ltrim($path, '/'));
    }
}