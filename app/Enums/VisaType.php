<?php

namespace App\Enums;

enum VisaType: string
{
    case Tourist = 'tourist';
    case Business = 'business';
    case Electronic = 'electronic';

    public function label(): string
    {
        return match ($this) {
            self::Tourist => 'سياحية',
            self::Business => 'تجارية',
            self::Electronic => 'إلكترونية',
        };
    }
}
