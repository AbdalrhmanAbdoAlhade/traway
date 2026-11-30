<?php

namespace App\Enums;

enum FlightBookingStatus: string
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
    case Refunded = 'refunded';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'قيد المراجعة',
            self::Confirmed => 'مؤكد',
            self::Completed => 'مقفلة',
            self::Cancelled => 'ملغي',
            self::Refunded => 'ملغي · مسترد',
        };
    }
}
