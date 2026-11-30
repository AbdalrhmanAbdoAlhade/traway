<?php

namespace App\Enums;

enum ServiceType: string
{
    case Flight = 'flight';
    case Hotel = 'hotel';
    case Trip = 'trip';
    case Visa = 'visa';
    case Esim = 'esim';

    public function label(): string
    {
        return match ($this) {
            self::Flight => 'طيران',
            self::Hotel => 'فنادق',
            self::Trip => 'رحلات',
            self::Visa => 'تأشيرات',
            self::Esim => 'eSIM',
        };
    }
}
