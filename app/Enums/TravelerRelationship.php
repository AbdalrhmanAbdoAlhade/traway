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
        return match ($this) {
            self::Self     => 'نفس العميل',
            self::Spouse   => 'الزوج/الزوجة',
            self::Child    => 'طفل',
            self::Parent   => 'والد/والدة',
            self::Sibling  => 'أخ/أخت',
            self::Relative => 'قريب',
            self::Friend   => 'صديق',
            self::Other    => 'أخرى',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
