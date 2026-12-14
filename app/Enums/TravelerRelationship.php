<?php

namespace App\Enums;

enum TravelerRelationship: string
{
    case Self     = 'self';
    case Spouse   = 'spouse';
    case Child    = 'child';
    case Parent   = 'parent';
    case Sibling  = 'sibling';
    case Relative = 'relative';
    case Friend   = 'friend';
    case Other    = 'other';

    public function label(): string
    {
        $ar = app()->getLocale() === 'ar';

        return match ($this) {
            self::Self     => $ar ? 'نفس العميل' : 'The customer',
            self::Spouse   => $ar ? 'الزوج/الزوجة' : 'Spouse',
            self::Child    => $ar ? 'طفل' : 'Child',
            self::Parent   => $ar ? 'والد/والدة' : 'Parent',
            self::Sibling  => $ar ? 'أخ/أخت' : 'Sibling',
            self::Relative => $ar ? 'قريب' : 'Relative',
            self::Friend   => $ar ? 'صديق' : 'Friend',
            self::Other    => $ar ? 'أخرى' : 'Other',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
