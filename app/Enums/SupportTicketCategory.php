<?php

namespace App\Enums;

enum SupportTicketCategory: string
{
    case General = 'general';
    case Booking = 'booking';
    case Payment = 'payment';
    case Visa    = 'visa';
    case Hotel   = 'hotel';
    case Trip    = 'trip';
    case Esim    = 'esim';
    case Account = 'account';
    case Refund  = 'refund';

    public function label(): string
    {
        return match ($this) {
            self::General => 'استفسار عام',
            self::Booking => 'مشكلة حجز',
            self::Payment => 'مدفوعات',
            self::Visa    => 'تأشيرة',
            self::Hotel   => 'فندق',
            self::Trip    => 'رحلة',
            self::Esim    => 'شريحة eSIM',
            self::Account => 'الحساب',
            self::Refund  => 'استرداد',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
