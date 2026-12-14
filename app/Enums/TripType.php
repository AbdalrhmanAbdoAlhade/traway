<?php

namespace App\Enums;

enum TripType: string
{
    case Adventure = 'adventure';
    case DailyTour = 'daily_tour';
    case Cultural = 'cultural';
    case GroupProgram = 'group_program';

    public function label(): string
    {
        $ar = app()->getLocale() === 'ar';

        return match ($this) {
            self::Adventure => $ar ? 'مغامرة' : 'Adventure',
            self::DailyTour => $ar ? 'جولة يومية' : 'Daily tour',
            self::Cultural => $ar ? 'ثقافية' : 'Cultural',
            self::GroupProgram => $ar ? 'برنامج جماعي' : 'Group program',
        };
    }
}
