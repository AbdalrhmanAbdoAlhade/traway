<?php

namespace App\Enums;

enum BookingStatus: string
{
    case NEW         = 'new';
    case CONFIRMED   = 'confirmed';
    case CHECKED_IN  = 'checked_in';
    case COMPLETED   = 'completed';
    case CANCELLED   = 'cancelled';
    case REFUNDED    = 'refunded';

    public function isTerminal(): bool
    {
        return in_array($this, [self::COMPLETED, self::CANCELLED, self::REFUNDED], true);
    }

    public function canTransitionTo(self $to): bool
    {
        return match ($this) {
            self::NEW        => in_array($to, [self::CONFIRMED, self::CANCELLED], true),
            self::CONFIRMED  => in_array($to, [self::CHECKED_IN, self::COMPLETED, self::CANCELLED], true),
            self::CHECKED_IN => in_array($to, [self::COMPLETED, self::CANCELLED], true),
            self::COMPLETED  => $to === self::REFUNDED,
            self::CANCELLED, self::REFUNDED => false,
        };
    }
}