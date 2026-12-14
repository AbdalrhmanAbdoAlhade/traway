<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PlatformSetting extends Model
{
    protected $fillable = [
        'group',
        'key',
        'value',
        'type',
    ];

    protected function casts(): array
    {
        return [
            'value' => 'array',
        ];
    }

    /** قراءة قيمة مفتاح */
    public static function read(string $key, mixed $default = null): mixed
    {
        $row = self::where('key', $key)->first();

        return $row?->value ?? $default;
    }

    /** كتابة قيمة مفتاح (upsert) */
    public static function write(string $key, mixed $value, string $group = 'general', string $type = 'string'): void
    {
        self::updateOrCreate(
            ['key' => $key],
            ['value' => $value, 'group' => $group, 'type' => $type]
        );
    }
}
