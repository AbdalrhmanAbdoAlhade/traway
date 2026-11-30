<?php

namespace App\Enums;

enum SupportReplySenderType: string
{
    case Customer = 'customer';
    case Agent    = 'agent';
    case System   = 'system';

    public function label(): string
    {
        return match ($this) {
            self::Customer => 'العميل',
            self::Agent    => 'الدعم',
            self::System   => 'النظام',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
