<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class SettlementPeriod extends Model
{
    use BelongsToOrganization;

    public const STATUS_PENDING = 'pending';

    /** Reserved by a payout request that is waiting for approval. */
    public const STATUS_RESERVED = 'reserved';

    /** The linked payout is being processed. */
    public const STATUS_PROCESSING = 'processing';

    /** Money actually left the platform bank account. */
    public const STATUS_TRANSFERRED = 'transferred';

    /** Transfer failed or payout was rejected/cancelled; released for a new payout. */
    public const STATUS_FAILED = 'failed';

    /** Nothing payable (zero or negative result); closed without a transfer. */
    public const STATUS_NO_PAYOUT = 'no_payout';

    public const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'organization_id',
        'period_start',
        'period_end',
        'status',
        'hold_reason',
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
        'closed_at',
        'cancelled_at',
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
            'closed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(SettlementItem::class);
    }

    public function payoutItems(): HasMany
    {
        return $this->hasMany(PayoutItem::class);
    }

    public function payoutRequests(): BelongsToMany
    {
        return $this->belongsToMany(
            PayoutRequest::class,
            'payout_items',
            'settlement_period_id',
            'payout_request_id'
        )->withPivot(['amount_cents', 'active_settlement_period_id', 'released_at'])->withTimestamps();
    }

    /**
     * Legacy single-payout pointer kept for backwards compatibility.
     */
    public function payoutRequest(): BelongsTo
    {
        return $this->belongsTo(PayoutRequest::class);
    }

    public function statusHistories(): MorphMany
    {
        return $this->morphMany(StatusHistory::class, 'subject');
    }

    public function isOpen(): bool
    {
        // `no_payout` is terminal: there is nothing to transfer and nothing to
        // recompute. A failed payout releases the period back to `pending`.
        return in_array($this->status, [
            self::STATUS_PENDING,
            self::STATUS_FAILED,
        ], true);
    }

    public function isReserved(): bool
    {
        return in_array($this->status, [self::STATUS_RESERVED, self::STATUS_PROCESSING], true);
    }

    public function isTransferred(): bool
    {
        return $this->status === self::STATUS_TRANSFERRED;
    }

    public function isAvailableForPayout(): bool
    {
        return $this->status === self::STATUS_PENDING
            && (int) $this->due_cents > 0
            && ! $this->payoutItems()
                ->whereNotNull('active_settlement_period_id')
                ->exists();
    }

    public function scopeAvailableForPayout(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PENDING)
            ->where('due_cents', '>', 0)
            ->whereDoesntHave('payoutItems', fn (Builder $q) => $q->whereNotNull('active_settlement_period_id'));
    }
}
