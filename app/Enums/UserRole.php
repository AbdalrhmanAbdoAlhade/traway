<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case CompanyOwner = 'company_owner';
    case HotelOwner = 'hotel_owner';
    case Employee = 'employee';

    public static function fromAccountType(string $accountType): ?self
    {
        return match ($accountType) {
            'admin' => self::Admin,
            'company' => self::CompanyOwner,
            'hotel' => self::HotelOwner,
            'employee' => self::Employee,
            default => null,
        };
    }

    public function isOwner(): bool
    {
        return in_array($this, [self::CompanyOwner, self::HotelOwner], true);
    }
}
