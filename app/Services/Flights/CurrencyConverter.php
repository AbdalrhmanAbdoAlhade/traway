<?php

namespace App\Services\Flights;

use App\Models\CurrencyRate;
use RuntimeException;

class CurrencyConverter
{
    /**
     * @param  float  $providerAmount  المبلغ بعملة المزوّد (EGP)
     * @param  float  $markupPercent   نسبة هامش Traway (من الإعدادات flights.markup_percent)
     * @return array{rate: string, base_usd: float, markup_amount: float, total_usd: float}
     */
    public function quote(float $providerAmount, float $markupPercent = 0.0, string $from = 'EGP', string $to = 'USD'): array
    {
        $rate = CurrencyRate::current($from, $to);

        if (! $rate) {
            throw new RuntimeException("لا يوجد سعر صرف نشط من {$from} إلى {$to}.");
        }

        $rateValue = (float) $rate->rate;
        $baseUsd = round($providerAmount * $rateValue, 2);
        $markup = round($baseUsd * ($markupPercent / 100), 2);

        return [
            'rate' => (string) $rate->rate,
            'base_usd' => $baseUsd,
            'markup_amount' => $markup,
            'total_usd' => round($baseUsd + $markup, 2),
        ];
    }
}