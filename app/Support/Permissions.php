<?php

namespace App\Support;

final class Permissions
{
    public const MODULES = [
        'partners'      => 'الشركاء',
        'trips_hotels'  => 'الرحلات والفنادق',
        'bookings'      => 'الحجوزات',
        'visa_catalog'  => 'كتالوج التأشيرات',
        'finance'       => 'المالية والتحويلات',
        'customers'     => 'العملاء',
        'employees'     => 'الموظفون',
        'roles'         => 'الأدوار والصلاحيات',
    ];

    public const ACTIONS = ['view', 'add', 'edit', 'delete', 'approve'];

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
