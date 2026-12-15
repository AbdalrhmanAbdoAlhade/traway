<?php

namespace App\Support;

use App\Enums\EmployeeRoleType;
use App\Models\User;

final class Permissions
{
    /**
     * Platform administration modules.
     */
    public const ADMIN_MODULES = [
        'partners'          => 'الشركاء',
        'trips_hotels'      => 'الرحلات والفنادق',
        'bookings'          => 'الحجوزات',
        'visa_catalog'      => 'كتالوج التأشيرات',
        'finance'           => 'المالية والتحويلات',
        'customers'         => 'العملاء',
        'roles'             => 'الأدوار والصلاحيات',
        'employees'         => 'الموظفون',
    ];

    public const TOURISM_MODULES = [
    'dashboard'         => 'لوحة التحكم',
    'trips'             => 'الرحلات والبرامج',
    'bookings'          => 'الحجوزات',
    'visa_requests'     => 'طلبات التأشيرات',
    'finance'           => 'التقارير المالية',
    'content'           => 'المحتوى والعروض',
    'employees'         => 'الفريق والصلاحيات',
    'roles'             => 'الأدوار',
    'settings'          => 'إعدادات الشركة',
];

public const HOTEL_MODULES = [
    'dashboard'         => 'لوحة التحكم',
    'rooms'             => 'الغرف والأسعار',
    'bookings'          => 'الحجوزات',
    'checkin'           => 'الاستقبال والوصول',
    'finance'           => 'التقارير المالية',
    'employees'         => 'الموظفون',
    'roles'             => 'صلاحيات الأدوار',
    'hotel_profile'     => 'ملف الفندق',
    'reports'           => 'التقارير',
];

    /**
     * Union of every currently supported module.
     */
    public const MODULES = [
        'partners'          => 'الشركاء',
        'trips_hotels'      => 'الرحلات والفنادق',
        'bookings'          => 'الحجوزات',
        'visa_catalog'      => 'كتالوج التأشيرات',
        'finance'           => 'المالية والتحويلات',
        'customers'         => 'العملاء',
        'roles'             => 'الأدوار والصلاحيات',
        'employees'         => 'الموظفون',
        'trips'             => 'الرحلات والبرامج',
        'visa_requests'     => 'طلبات التأشيرات',
        'content'           => 'المحتوى والعروض',
        'settings'          => 'إعدادات الشركة',
        'rooms'             => 'الغرف والأسعار',
        'checkin'           => 'الاستقبال والوصول',
        'hotel_profile'     => 'ملف الفندق',
        'reports'           => 'التقارير',
      'dashboard' => 'لوحة التحكم',
    ];

    public const ACTIONS = [
        'view',
        'add',
        'edit',
        'delete',
        'approve',
        'review',
        'export',
    ];

    public static function modulesForContext(?string $context = 'admin'): array
    {
        return match ($context) {
            'admin', 'admin_staff' => self::MODULES,
            'tourism', 'tourism_company' => self::TOURISM_MODULES,
            'hotel' => self::HOTEL_MODULES,
            'partner', 'partner_staff' => self::ADMIN_MODULES,
            default => self::ADMIN_MODULES,
        };
    }

    public static function modulesForRoleType(
        EmployeeRoleType $type,
        ?string $partnerType = null
    ): array {
        if ($type->isAdminSide()) {
            return self::MODULES;
        }

        return match ($partnerType) {
            'tourism_company', 'tourism' => self::TOURISM_MODULES,
            'hotel' => self::HOTEL_MODULES,
            default => [],
        };
    }

    public static function modulesForUser(User $user): array
    {
        if ($user->isAdmin()) {
            return self::MODULES;
        }

        if ($user->isAdminStaff()) {
            return self::MODULES;
        }

        if ($user->partner_id && $user->partner) {
            return self::modulesForRoleType(
                $user->isOwner()
                    ? EmployeeRoleType::Partner
                    : EmployeeRoleType::PartnerStaff,
                $user->partner->type->value,
            );
        }

        return self::ADMIN_MODULES;
    }

    public static function isValidMatrix(array $matrix): bool
    {
        if ($matrix === []) {
            return false;
        }

        foreach ($matrix as $module => $actions) {
            if (! isset(self::MODULES[$module]) || ! is_array($actions) || $actions === []) {
                return false;
            }

            if (count($actions) !== count(array_intersect($actions, self::ACTIONS))) {
                return false;
            }
        }

        return true;
    }

    /**
     * Kept for compatibility with existing employee permission requests.
     * Role requests must validate the original matrix without normalizing it.
     */
    public static function normalize(array $matrix): array
    {
        return array_map(
            fn ($actions) => array_values(array_intersect($actions, self::ACTIONS)),
            array_intersect_key($matrix, self::MODULES)
        );
    }
}
