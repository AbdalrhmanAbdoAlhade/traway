<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SettlementItem extends Model
{
    protected $fillable = [
        'settlement_period_id',
        'partner_ledger_entry_id',
        'amount_cents',
    ];

    protected function casts(): array
    {
        return [
            'amount_cents' => 'integer',
        ];
    }

    public function period(): BelongsTo
    {
        return $this->belongsTo(SettlementPeriod::class, 'settlement_period_id');
    }

    public function entry(): BelongsTo
    {
        return $this->belongsTo(PartnerLedgerEntry::class, 'partner_ledger_entry_id');
    }
}