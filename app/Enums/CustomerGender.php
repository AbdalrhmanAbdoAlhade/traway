<?php

namespace App\Enums;

enum CustomerGender: string
{
    case Male   = 'male';
    case Female = 'female';
    case Other  = 'other';

    public function label(): string
    {
        $ar = app()->getLocale() === 'ar';

        return match ($this) {
            self::Male   => $ar ? 'ذكر' : 'Male',
            self::Female => $ar ? 'أنثى' : 'Female',
            self::Other  => $ar ? 'غير محدد' : 'Not specified',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
