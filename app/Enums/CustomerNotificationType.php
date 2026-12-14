<?php

namespace App\Enums;

/**
 * أنواع إشعارات العميل.
 * يُستخدم في customer_notifications.type + في إنشاء الإشعار من الخدمات.
 */
enum CustomerNotificationType: string
{
    case System      = 'system';
    case Booking     = 'booking';
    case Payment     = 'payment';
    case Promotion   = 'promotion';
    case Visa        = 'visa';
    case Hotel       = 'hotel';
    case Trip        = 'trip';
    case Esim        = 'esim';
    case Support     = 'support';
    case Account     = 'account';

    public function label(): string
    {
        return match ($this) {
            self::System      => 'النظام',
            self::Booking     => 'الحجوزات',
            self::Payment     => 'المدفوعات',
            self::Promotion   => 'العروض',
            self::Visa        => 'التأشيرات',
            self::Hotel       => 'الفنادق',
            self::Trip        => 'الرحلات',
            self::Esim        => 'الشرائح',
            self::Support     => 'الدعم الفني',
            self::Account     => 'الحساب',
        };
    }

    /** أيقونة افتراضية لكل نوع (يستخدمها الـ frontend) */
    public function icon(): string
    {
        return match ($this) {
            self::System      => 'info',
            self::Booking     => 'ticket',
            self::Payment     => 'card',
            self::Promotion   => 'tag',
            self::Visa        => 'stamp',
            self::Hotel       => 'bed',
            self::Trip        => 'plane',
            self::Esim        => 'sim',
            self::Support     => 'life-buoy',
            self::Account     => 'user',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
