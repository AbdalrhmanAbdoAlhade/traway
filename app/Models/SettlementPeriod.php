<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SettlementPeriod extends Model
{
    use BelongsToOrganization;

    public const STATUS_PENDING = 'pending';

    public const STATUS_PROCESSING = 'processing';

    public const STATUS_TRANSFERRED = 'transferred';

    public const STATUS_FAILED = 'failed';

    protected $fillable = [
        'organization_id',
        'period_start',
        'period_end',
        'status',
        'sales_cents',
        'commission_cents',
        'refunds_cents',
        'gateway_fees_cents',
        'chargebacks_cents',
        'adjustments_cents',
        'net_cents',
        'carried_in_cents',
        'carried_out_cents',
        'due_cents',
        'items_count',
        'payout_request_id',
        'computed_at',
        'submitted_at',
        'transferred_at',
        'failure_reason',
    ];

    protected function casts(): array
    {
        return [
            'period_start' => 'date',
            'period_end' => 'date',
            'sales_cents' => 'integer',
            'commission_cents' => 'integer',
            'refunds_cents' => 'integer',
            'gateway_fees_cents' => 'integer',
            'chargebacks_cents' => 'integer',
            'adjustments_cents' => 'integer',
            'net_cents' => 'integer',
            'carried_in_cents' => 'integer',
            'carried_out_cents' => 'integer',
            'due_cents' => 'integer',
            'items_count' => 'integer',
            'computed_at' => 'datetime',
            'submitted_at' => 'datetime',
            'transferred_at' => 'datetime',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(SettlementItem::class);
    }

    public function payoutRequest(): BelongsTo
    {
        return $this->belongsTo(PayoutRequest::class);
    }

    /**
     * Only pending and failed periods may be recomputed (G0.8).
     */
    public function isOpen(): bool
    {
        return in_array($this->status, [self::STATUS_PENDING, self::STATUS_FAILED], true);
    }
}