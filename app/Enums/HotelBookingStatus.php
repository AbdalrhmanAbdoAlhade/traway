<?php

namespace App\Enums;

enum HotelBookingStatus: string
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case CheckedIn = 'checked_in';
    case CheckedOut = 'checked_out';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'بانتظار التأكيد',
            self::Confirmed => 'مؤكد',
            self::CheckedIn => 'وصل',
            self::CheckedOut => 'غادر',
            self::Cancelled => 'ملغي',
        };
    }

    public function occupiesRoom(): bool
    {
        return in_array($this, [self::Confirmed, self::CheckedIn], true);
    }
}
