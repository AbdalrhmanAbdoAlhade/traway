<?php

namespace App\Enums;

enum EsimOrderStatus: string
{
    case Pending = 'pending';
    case Active = 'active';
    case Closed = 'closed';
    case Refunded = 'refunded';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'قيد المراجعة',
            self::Active => 'مؤكد',
            self::Closed => 'مقفلة',
            self::Refunded => 'ملغي · مسترد',
        };
    }
}
