<?php

namespace App\Enums;

enum TravelerIdType: string
{
    case NationalId = 'national_id';
    case Passport   = 'passport';
    case Iqama      = 'iqama';

    public function label(): string
    {
        $ar = app()->getLocale() === 'ar';

        return match ($this) {
            self::NationalId => $ar ? 'بطاقة وطنية' : 'National ID',
            self::Passport   => $ar ? 'جواز سفر' : 'Passport',
            self::Iqama      => $ar ? 'إقامة' : 'Residence permit',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
