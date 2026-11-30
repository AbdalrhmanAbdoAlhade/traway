<?php

namespace App\Enums;

enum BookingSource: string
{
    case Traway = 'traway';
    case Direct = 'direct';

    public function label(): string
    {
        return match ($this) {
            self::Traway => 'Traway',
            self::Direct => 'مباشر',
        };
    }
}
