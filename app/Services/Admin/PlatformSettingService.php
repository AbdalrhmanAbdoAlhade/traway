<?php

namespace App\Services\Admin;

use App\Models\PlatformSetting;
use Illuminate\Support\Arr;

class PlatformSettingService
{
    /** المجموعات الأربع اللي في واجهة إعدادات المنصة */
    public const GROUPS = ['flights', 'visas', 'support', 'payments'];

    /** كل الإعدادات مجمّعة حسب group */
    public function allGrouped(): array
    {
        $settings = PlatformSetting::orderBy('group')->orderBy('key')->get();

        $grouped = [];
        foreach (self::GROUPS as $g) {
            $grouped[$g] = [];
        }

        foreach ($settings as $s) {
            if (! isset($grouped[$s->group])) {
                $grouped[$s->group] = [];
            }
            $grouped[$s->group][$s->key] = [
                'value' => $s->value,
                'type' => $s->type,
            ];
        }

        return $grouped;
    }

    /** تحديث مجموعة من الإعدادات دفعة واحدة */
    public function updateGroup(string $group, array $payload): array
    {
        $updated = [];

        foreach ($payload as $key => $value) {
            $fullKey = "{$group}.{$key}";
            $type = $this->detectType($value);

            PlatformSetting::updateOrCreate(
                ['key' => $fullKey],
                [
                    'group' => $group,
                    'value' => $value,
                    'type' => $type,
                ]
            );

            $updated[] = $fullKey;
        }

        return $updated;
    }

    /** حفظ كل المجموعات دفعة واحدة (من زر "حفظ التغييرات") */
    public function saveAll(array $groups): array
    {
        $saved = [];

        foreach ($groups as $group => $payload) {
            if (! in_array($group, self::GROUPS, true)) {
                continue;
            }
            $saved = array_merge($saved, $this->updateGroup($group, $payload));
        }

        return $saved;
    }

    private function detectType(mixed $value): string
    {
        if (is_bool($value)) {
            return 'boolean';
        }
        if (is_int($value)) {
            return 'integer';
        }
        if (is_array($value)) {
            return 'array';
        }

        return 'string';
    }
}
