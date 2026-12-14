<?php

namespace App\Services\Flights\Ndc;

final class NdcAmount
{
    /** يقرأ {"amount": 12.5, "currency"|"currencyCode": "EGP"} أو رقم مباشر. */
    public static function value(mixed $node): float
    {
        if (is_array($node)) {
            return round((float) ($node['amount'] ?? 0), 3);
        }

        return round((float) $node, 3);
    }

    public static function currency(mixed $node, string $default = 'EGP'): string
    {
        if (is_array($node)) {
            $code = $node['currency'] ?? $node['currencyCode'] ?? null;
            if (is_string($code) && $code !== '') {
                return strtoupper($code);
            }
        }

        return $default;
    }
}