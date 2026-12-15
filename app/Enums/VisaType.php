<?php

namespace App\Enums;

enum VisaType: string
{
    case Tourist = 'tourist';
    case Business = 'business';
    case Electronic = 'electronic';

    public function label(): string
    {
        $ar = app()->getLocale() === 'ar';

        return match ($this) {
            self::Tourist => $ar ? 'سياحية' : 'Tourist',
            self::Business => $ar ? 'تجارية' : 'Business',
            self::Electronic => $ar ? 'إلكترونية' : 'Electronic',
        };
    }
}
