<?php

namespace App\Enums;

enum FlightBookingSource: string
{
    case Manual = 'manual';
    case Ndc = 'ndc';

    public function label(): string
    {
        return match ($this) {
            self::Manual => 'يدوي',
            self::Ndc => 'NDC',
        };
    }
}