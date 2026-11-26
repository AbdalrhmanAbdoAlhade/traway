<?php

namespace App\Enums;

enum SettlementStatus: string
{
    case PENDING    = 'pending';
    case PROCESSING = 'processing';
    case PAID       = 'paid';
    case FAILED     = 'failed';
    case CANCELLED  = 'cancelled';

    public function canTransitionTo(self $to): bool
    {
        return match ($this) {
            self::PENDING    => in_array($to, [self::PROCESSING, self::PAID, self::CANCELLED], true),
            self::PROCESSING => in_array($to, [self::PAID, self::FAILED, self::CANCELLED], true),
            self::PAID       => false,
            self::FAILED     => $to === self::CANCELLED,
            self::CANCELLED  => false,
        };
    }
}