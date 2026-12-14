<?php

namespace App\Enums;

/**
 * نوع الكيان المُفضّل (يُستخدم فقط للتحقق + للفلترة بسهولة بدل favoritable_type).
 * القيمة الفعلية في قاعدة البيانات تُخزّن في favoritable_type (اسم الموديل),
 * لكن favorite_type هنا يساعد على التحقق السريع + الفلترة في الـ API.
 */
enum FavoriteType: string
{
    case Trip         = 'trip';
    case Hotel        = 'hotel';
    case VisaCountry  = 'visa_country';
    case Destination  = 'destination';

    public function label(): string
    {
        return match ($this) {
            self::Trip         => 'رحلة',
            self::Hotel        => 'فندق',
            self::VisaCountry  => 'دولة تأشيرة',
            self::Destination  => 'وجهة',
        };
    }

    /** يحوّل النوع إلى اسم الموديل المرتبط (App\Models\...) */
    public function modelClass(): string
    {
        return match ($this) {
            self::Trip         => \App\Models\Trip::class,
            self::Hotel        => \App\Models\HotelProfile::class,
            self::VisaCountry  => \App\Models\VisaCountry::class,
            self::Destination  => \App\Models\Trip::class, // وجهات تُستخرج من الرحلات
        };
    }

    /** عكسية: من favoritable_type إلى FavoriteType */
    public static function fromModelClass(string $class): ?self
    {
        return match ($class) {
            \App\Models\Trip::class         => self::Trip,
            \App\Models\HotelProfile::class => self::Hotel,
            \App\Models\VisaCountry::class  => self::VisaCountry,
            default                         => null,
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
