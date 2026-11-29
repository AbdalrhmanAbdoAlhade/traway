<?php

namespace App\Support;

class Money
{
    public const CURRENCY = 'USD';

    public static function format(int $cents): string
    {
        return number_format($cents / 100, 2, '.', '');
    }

    /**
     * Basis points of an amount, rounded half up.
     */
    public static function bp(int $cents, int $basisPoints): int
    {
        return (int) round($cents * $basisPoints / 10000);
    }
}
