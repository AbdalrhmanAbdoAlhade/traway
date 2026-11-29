<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PayoutItem extends Model
{
    protected $fillable = [
        'payout_request_id',
        'settlement_period_id',
        'amount_cents',
        'active_settlement_period_id',
        'released_at',
    ];

    protected function casts(): array
    {
        return [
            'amount_cents' => 'integer',
            'released_at' => 'datetime',
        ];
    }

    public function payoutRequest(): BelongsTo
    {
        return $this->belongsTo(PayoutRequest::class);
    }

    public function settlementPeriod(): BelongsTo
    {
        return $this->belongsTo(SettlementPeriod::class);
    }

    public function isActive(): bool
    {
        return $this->active_settlement_period_id !== null && $this->released_at === null;
    }

    /**
     * Release the reservation while keeping the audit row.
     */
    public function release(): void
    {
        if ($this->released_at === null) {
            $this->forceFill([
                'active_settlement_period_id' => null,
                'released_at' => now(),
            ])->save();
        }
    }
}
