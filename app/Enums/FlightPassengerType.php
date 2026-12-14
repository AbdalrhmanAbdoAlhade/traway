<?php

namespace App\Enums;

enum FlightPassengerType: string
{
    case Adult = 'ADT';
    case Child = 'CHD';
    case Infant = 'INF';

    public function label(): string
    {
        return match ($this) {
            self::Adult => 'بالغ',
            self::Child => 'طفل',
            self::Infant => 'رضيع',
        };
    }
}