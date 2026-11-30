<?php

namespace App\Enums;

enum RoomRateStatus: string
{
    case Available = 'available';   // متاح (أخضر)
    case Holiday = 'holiday';       // عطلة / سعر مرتفع (أصفر)
    case Closed = 'closed';         // البيع مقفول (وردي)

    public function label(): string
    {
        return match ($this) {
            self::Available => 'متاح',
            self::Holiday => 'عطلة / سعر مرتفع',
            self::Closed => 'البيع مقفول',
        };
    }
}
