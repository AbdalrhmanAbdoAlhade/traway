<?php

namespace App\Enums;

enum BookingStatus: string
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        $ar = app()->getLocale() === 'ar';

        return match ($this) {
            self::Pending => $ar ? 'قيد الانتظار' : 'Pending',
            self::Confirmed => $ar ? 'مؤكد' : 'Confirmed',
            self::Cancelled => $ar ? 'ملغي' : 'Cancelled',
        };
    }
}
