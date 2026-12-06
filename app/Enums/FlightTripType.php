<?php

namespace App\Enums;

enum FlightTripType: string
{
    case OneWay = 'one_way';
    case RoundTrip = 'round_trip';
    case MultiCity = 'multi_city';

    public function label(): string
    {
        return match ($this) {
            self::OneWay => 'ذهاب فقط',
            self::RoundTrip => 'ذهاب وعودة',
            self::MultiCity => 'وجهات متعددة',
        };
    }
}