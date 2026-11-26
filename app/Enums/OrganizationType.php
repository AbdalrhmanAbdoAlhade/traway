<?php

namespace App\Enums;

enum OrganizationType: string
{
    case PLATFORM         = 'platform';
    case COMPANY          = 'company';
    case HOTEL            = 'hotel';
    case SERVICE_PROVIDER = 'service_provider';

    public function label(): string
    {
        return match ($this) {
            self::PLATFORM         => 'Platform',
            self::COMPANY          => 'Tourism Company',
            self::HOTEL            => 'Hotel',
            self::SERVICE_PROVIDER => 'Service Provider',
        };
    }

    public function isPartner(): bool
    {
        return in_array($this, [self::COMPANY, self::HOTEL, self::SERVICE_PROVIDER], true);
    }
}