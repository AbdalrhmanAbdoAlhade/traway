<?php

namespace App\Models;

use App\Support\Money;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class PayoutRequest extends Model
{
    public const STATUS_REQUESTED = 'requested';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_PROCESSING = 'processing';

    public const STATUS_TRANSFERRED = 'transferred';

    public const STATUS_FAILED = 'failed';

    public const STATUS_REJECTED = 'rejected';

    public const STATUS_CANCELLED = 'cancelled';

    public const METHOD_MANUAL = 'manual';

    public const METHOD_GATEWAY = 'gateway';

    protected $fillable = [
        'reference',
        'organization_id',
        'payout_account_id',
        'amount_cents',
        'currency',
        'status',
        'method',
        'provider_payout_id',
        'requested_by',
        'requested_at',
        'approved_by',
        'approved_at',
        'rejected_by',
        'rejected_at',
        'rejection_reason',
        'processed_by',
        'processing_at',
        'confirmed_by',
        'confirmed_at',
        'bank_reference',
        'receipt_path',
        'transferred_at',
        'failure_reason',
        'cancelled_at',
        'cancellation_reason',
        'notes',
    ];

    protected static function booted(): void
    {
        static::saving(function (PayoutRequest $request): void {
            if ($request->currency !== null && strtoupper((string) $request->currency) !== Money::CURRENCY) {
                throw new \LogicException('Payout requests are USD-only.');
            }

            $request->currency = Money::CURRENCY;
        });
    }

    protected function casts(): array
    {
        return [
            'amount_cents' => 'integer',
            'requested_at' => 'datetime',
            'approved_at' => 'datetime',
            'rejected_at' => 'datetime',
            'processing_at' => 'datetime',
            'confirmed_at' => 'datetime',
            'transferred_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function payoutAccount(): BelongsTo
    {
        return $this->belongsTo(PayoutAccount::class);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function rejecter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'rejected_by');
    }

    public function processor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }

    public function confirmer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(PayoutItem::class);
    }

    public function settlements(): BelongsToMany
    {
        return $this->belongsToMany(
            SettlementPeriod::class,
            'payout_items',
            'payout_request_id',
            'settlement_period_id'
        )->withPivot(['amount_cents', 'active_settlement_period_id', 'released_at'])->withTimestamps();
    }

    public function statusHistories(): MorphMany
    {
        return $this->morphMany(StatusHistory::class, 'subject');
    }

    public function isActiveReservation(): bool
    {
        return in_array($this->status, [
            self::STATUS_REQUESTED,
            self::STATUS_APPROVED,
            self::STATUS_PROCESSING,
        ], true);
    }

    public function isTerminal(): bool
    {
        return in_array($this->status, [
            self::STATUS_TRANSFERRED,
            self::STATUS_FAILED,
            self::STATUS_REJECTED,
            self::STATUS_CANCELLED,
        ], true);
    }
}
