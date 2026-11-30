<?php

namespace App\Support;

/**
 * Catalog of modules & actions used across Admin + Partner dashboards.
 * Matches the Roles & Permissions UI screens.
 */
final class Permissions
{
    /**
     * Admin (Traway) modules — as shown in الأدوار والصلاحيات screen.
     */
    public const ADMIN_MODULES = [
        'partners'      => 'الشركاء',
        'trips_hotels'  => 'الرحلات والفنادق',
        'bookings'      => 'الحجوزات',
        'visa_catalog'  => 'كتالوج التأشيرات',
        'finance'       => 'المالية والتحويلات',
        'customers'     => 'العملاء',
        'roles'         => 'الأدوار والصلاحيات',
        'employees'     => 'الموظفون',
    ];

    /**
     * Tourism company modules.
     */
    public const TOURISM_MODULES = [
        'trips'         => 'الرحلات والبرامج',
        'bookings'      => 'الحجوزات',
        'visa_requests' => 'طلبات التأشيرات',
        'finance'       => 'التقارير المالية',
        'content'       => 'المحتوى والعروض',
        'employees'     => 'الفريق والصلاحيات',
        'roles'         => 'الأدوار',
        'settings'      => 'إعدادات الشركة',
    ];

    /**
     * Hotel modules (operational).
     */
    public const HOTEL_MODULES = [
        'rooms'         => 'الغرف والأسعار',
        'bookings'      => 'الحجوزات',
        'checkin'       => 'الاستقبال والوصول',
        'finance'       => 'التقارير المالية',
        'employees'     => 'الموظفون',
        'roles'         => 'صلاحيات الأدوار',
        'hotel_profile' => 'ملف الفندق',
        'reports'       => 'التقارير',
    ];

    /**
     * Unified list used for validation (all possible keys).
     */
    public const MODULES = [
        // Admin
        'partners'      => 'الشركاء',
        'trips_hotels'  => 'الرحلات والفنادق',
        'bookings'      => 'الحجوزات',
        'visa_catalog'  => 'كتالوج التأشيرات',
        'finance'       => 'المالية والتحويلات',
        'customers'     => 'العملاء',
        'roles'         => 'الأدوار والصلاحيات',
        'employees'     => 'الموظفون',
        // Tourism
        'trips'         => 'الرحلات والبرامج',
        'visa_requests' => 'طلبات التأشيرات',
        'content'       => 'المحتوى والعروض',
        'settings'      => 'إعدادات الشركة',
        // Hotel
        'rooms'         => 'الغرف والأسعار',
        'checkin'       => 'الاستقبال والوصول',
        'hotel_profile' => 'ملف الفندق',
        'reports'       => 'التقارير',
    ];

    /**
     * Actions shown in UI:
     * عرض | إضافة | تعديل | حذف | موافقة/تصدير
     */
    public const ACTIONS = ['view', 'add', 'edit', 'delete', 'approve', 'export'];

    public static function modulesForContext(?string $context = 'admin'): array
    {
        return match ($context) {
            'tourism', 'tourism_company' => self::TOURISM_MODULES,
            'hotel' => self::HOTEL_MODULES,
            default => self::ADMIN_MODULES,
        };
    }

    public static function isValidMatrix(array $matrix): bool
    {
        foreach ($matrix as $module => $actions) {
            if (! isset(self::MODULES[$module]) || ! is_array($actions)) {
                return false;
            }

            if ($actions === [] || count($actions) !== count(array_intersect($actions, self::ACTIONS))) {
                return false;
            }
        }

        return true;
    }

    public static function normalize(array $matrix): array
    {
        return array_map(
            fn ($actions) => array_values(array_intersect($actions, self::ACTIONS)),
            array_intersect_key($matrix, self::MODULES)
        );
    }
}
