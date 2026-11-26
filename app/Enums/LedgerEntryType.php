<?php

namespace App\Enums;

enum LedgerEntryType: string
{
    case SALE         = 'sale';
    case COMMISSION   = 'commission';
    case REFUND       = 'refund';
    case GATEWAY_FEE  = 'gateway_fee';
    case CHARGEBACK   = 'chargeback';
    case PAYOUT       = 'payout';
    case ADJUSTMENT   = 'adjustment';

    /** هل يدخل في تسوية الدورة؟ */
    public function isSettleable(): bool
    {
        return $this !== self::PAYOUT;
    }

    /** إشارة القيد المتوقعة */
    public function expectedSign(): int
    {
        return match ($this) {
            self::SALE       => +1,
            self::COMMISSION => -1,
            self::REFUND     => -1,
            self::GATEWAY_FEE => -1,
            self::CHARGEBACK => -1,
            self::PAYOUT     => -1,
            self::ADJUSTMENT => 0, // حر
        };
    }
}