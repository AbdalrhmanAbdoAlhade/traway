<?php

namespace App\Enums;

enum RoomStatus: string
{
    case Active = 'active';
    case Maintenance = 'maintenance';
    case Inactive = 'inactive';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'صالحة',
            self::Maintenance => 'صيانة',
            self::Inactive => 'متوقفة',
        };
    }
}
