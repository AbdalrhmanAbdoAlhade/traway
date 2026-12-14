<?php

namespace App\Enums;

enum FlightBookingStatus: string
{
    case Pending = 'pending';
    case AwaitingPayment = 'awaiting_payment';
    case OnHold = 'on_hold';
    case Confirmed = 'confirmed';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
    case Refunded = 'refunded';
    case Failed = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'قيد المراجعة',
            self::AwaitingPayment => 'في انتظار الدفع',
            self::OnHold => 'محجوز مؤقتاً',
            self::Confirmed => 'مؤكد',
            self::Completed => 'مقفلة',
            self::Cancelled => 'ملغي',
            self::Refunded => 'ملغي · مسترد',
            self::Failed => 'فشل الحجز',
        };
    }
}