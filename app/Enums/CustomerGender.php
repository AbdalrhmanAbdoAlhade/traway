<?php

namespace App\Enums;

enum CustomerGender: string
{
    case Male   = 'male';
    case Female = 'female';
    case Other  = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Male   => 'ذكر',
            self::Female => 'أنثى',
            self::Other  => 'غير محدد',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
