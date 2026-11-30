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
        return match ($this) {
            self::Adventure => 'مغامرة',
            self::DailyTour => 'جولة يومية',
            self::Cultural => 'ثقافية',
            self::GroupProgram => 'برنامج جماعي',
        };
    }
}
