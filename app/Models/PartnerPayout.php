<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class PartnerPayout extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'partner_id',
        'reference',
        'period_from',
        'period_to',
        'gross_sales',
        'commission_rate',
        'platform_commission',
        'net_payable',
        'status',
        'paid_at',
        'payment_reference',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'period_from' => 'date',
            'period_to' => 'date',
            'gross_sales' => 'decimal:2',
            'commission_rate' => 'decimal:2',
            'platform_commission' => 'decimal:2',
            'net_payable' => 'decimal:2',
            'paid_at' => 'datetime',
        ];
    }

    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class);
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function isPaid(): bool
    {
        return $this->status === 'paid';
    }

    public static function generateReference(): string
    {
        $year = now()->year;
        $count = self::withTrashed()->whereYear('created_at', $year)->count() + 1;

        return sprintf('PO-%d-%04d', $year, $count);
    }
}
