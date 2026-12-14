<?php

namespace App\Enums;

/**
 * حالة الطلب عند المزوّد (Wonder Travel NDC).
 * العمود في الداتابيز نص عادي (من غير cast) عشان لو المزوّد أضاف حالة جديدة
 * ما يحصلش ValueError عند قراءة الحجز. استخدم tryFromProvider() في الـ services.
 */
enum FlightProviderOrderStatus: string
{
    case NotBooked = 'NotBooked';
    case OnHold = 'OnHold';
    case Booked = 'Booked';
    case Cancelled = 'Cancelled';
    case BookingFailed = 'BookingFailed';

    public static function tryFromProvider(?string $value): ?self
    {
        if ($value === null || $value === '') {
            return null;
        }

        foreach (self::cases() as $case) {
            if (strcasecmp($case->value, $value) === 0) {
                return $case;
            }
        }

        return null;
    }
}