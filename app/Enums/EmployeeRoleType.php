<?php

namespace App\Enums;

enum EmployeeRoleType: string
{
    case Admin        = 'admin';          // للأدمن فقط
    case AdminStaff   = 'admin_staff';    // لموظف الأدمن
    case Partner      = 'partner';        // لصاحب الشركة/الفندق
    case PartnerStaff = 'partner_staff';  // لموظف الفندق/الشركة

    public function label(): string
    {
        $ar = app()->getLocale() === 'ar';

        return match ($this) {
            self::Admin        => $ar ? 'للأدمن فقط' : 'Admin only',
            self::AdminStaff   => $ar ? 'لموظف الأدمن' : 'Admin staff',
            self::Partner      => $ar ? 'للشركة (صاحب الحساب)' : 'Partner (account owner)',
            self::PartnerStaff => $ar ? 'لموظف الفندق/الشركة' : 'Partner staff',
        };
    }

    /** تابع لجهة الإدارة (admin) */
    public function isAdminSide(): bool
    {
        return in_array($this, [self::Admin, self::AdminStaff], true);
    }

    /** تابع لجهة الشريك (partner) */
    public function isPartnerSide(): bool
    {
        return in_array($this, [self::Partner, self::PartnerStaff], true);
    }

    /** نوع الموظف (EmployeeType) المتوافق مع هذا الدور */
    public function compatibleEmployeeType(): ?EmployeeType
    {
        return match ($this) {
            self::AdminStaff   => EmployeeType::AdminStaff,
            self::PartnerStaff => EmployeeType::PartnerStaff,
            self::Admin,
            self::Partner      => null, // دول مش "موظفين" بل أدمن/أونر
        };
    }
}