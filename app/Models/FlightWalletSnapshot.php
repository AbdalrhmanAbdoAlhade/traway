<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** لقطة من رصيد محفظة الوكالة عند المزوّد (AgencyBalance). */
class FlightWalletSnapshot extends Model
{
    protected $fillable = [
        'currency', 'topup_balance', 'wallet_amount', 'credit_limit_balance',
        'outstanding_amount', 'is_blocked', 'fetched_at',
    ];

    protected function casts(): array
    {
        return [
            'topup_balance' => 'decimal:3',
            'wallet_amount' => 'decimal:3',
            'credit_limit_balance' => 'decimal:3',
            'outstanding_amount' => 'decimal:3',
            'is_blocked' => 'boolean',
            'fetched_at' => 'datetime',
        ];
    }

    public static function latestSnapshot(): ?self
    {
        return static::query()->orderByDesc('fetched_at')->orderByDesc('id')->first();
    }
}