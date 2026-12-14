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
        $ar = app()->getLocale() === 'ar';

        return match ($this) {
            self::Pending => $ar ? 'بانتظار التأكيد' : 'Pending confirmation',
            self::Confirmed => $ar ? 'مؤكد' : 'Confirmed',
            self::CheckedIn => $ar ? 'وصل' : 'Checked in',
            self::CheckedOut => $ar ? 'غادر' : 'Checked out',
            self::Cancelled => $ar ? 'ملغي' : 'Cancelled',
        };
    }

    public function occupiesRoom(): bool
    {
        return in_array($this, [self::Confirmed, self::CheckedIn], true);
    }
}
