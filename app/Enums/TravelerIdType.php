<?php

namespace App\Enums;

enum TravelerIdType: string
{
    case NationalId = 'national_id';
    case Passport   = 'passport';
    case Iqama      = 'iqama';

    public function label(): string
    {
        return match ($this) {
            self::NationalId => 'بطاقة وطنية',
            self::Passport   => 'جواز سفر',
            self::Iqama      => 'إقامة',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
