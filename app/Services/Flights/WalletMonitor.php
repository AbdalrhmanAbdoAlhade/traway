<?php

namespace App\Services\Flights;

use App\Models\FlightWalletSnapshot;
use App\Services\Flights\Contracts\FlightProviderInterface;
use App\Services\Flights\Ndc\NdcAmount;

class WalletMonitor
{
    /** أقصى عمر للقطة قبل ما نجيب واحدة جديدة. */
    private const MAX_AGE_MINUTES = 5;

    public function __construct(private readonly FlightProviderInterface $provider) {}

    public function refresh(): FlightWalletSnapshot
    {
        $data = $this->provider->agencyBalance();

        return FlightWalletSnapshot::create([
            'currency' => NdcAmount::currency($data['WalletAmount'] ?? null),
            'topup_balance' => NdcAmount::value($data['TopupBalance'] ?? 0),
            'wallet_amount' => NdcAmount::value($data['WalletAmount'] ?? 0),
            'credit_limit_balance' => NdcAmount::value($data['CreditLimitBalance'] ?? 0),
            'outstanding_amount' => NdcAmount::value($data['OdeysysOs'] ?? 0),
            'is_blocked' => (bool) ($data['IsBlocked'] ?? false),
            'fetched_at' => now(),
        ]);
    }

    public function current(): FlightWalletSnapshot
    {
        $latest = FlightWalletSnapshot::latestSnapshot();

        if ($latest && $latest->fetched_at->gt(now()->subMinutes(self::MAX_AGE_MINUTES))) {
            return $latest;
        }

        return $this->refresh();
    }

    /**
     * محافظ: بنقارن بـ wallet_amount بس (من غير credit limit)
     * لحد ما المزوّد يأكد إن الـ credit بيتحسب في الدفع.
     */
    public function canAfford(float $providerAmount): bool
    {
        $snapshot = $this->current();

        return ! $snapshot->is_blocked && (float) $snapshot->wallet_amount >= $providerAmount;
    }
}