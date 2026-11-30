<?php

namespace App\Enums;

enum PartnerType: string
{
    case TourismCompany = 'tourism_company';
    case Hotel = 'hotel';

    public function ownerRole(): UserRole
    {
        return match ($this) {
            self::TourismCompany => UserRole::CompanyOwner,
            self::Hotel => UserRole::HotelOwner,
        };
    }
}
