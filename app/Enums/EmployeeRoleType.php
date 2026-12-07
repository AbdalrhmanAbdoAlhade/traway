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
        return match ($this) {
            self::Admin        => 'للأدمن فقط',
            self::AdminStaff   => 'لموظف الأدمن',
            self::Partner      => 'للشركة (صاحب الحساب)',
            self::PartnerStaff => 'لموظف الفندق/الشركة',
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