<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EsimPackage extends Model
{
    protected $fillable = [
        'country', 'data_amount', 'validity_days', 'unlimited', 'provider_cost',
        'final_cost', 'sell_price', 'is_published', 'coverage', 'speed',
        'refund_policy', 'features', 'activation',
    ];

    protected function casts(): array
    {
        return [
            'unlimited' => 'boolean',
            'is_published' => 'boolean',
            'provider_cost' => 'decimal:2',
            'final_cost' => 'decimal:2',
            'sell_price' => 'decimal:2',
        ];
    }

    public function orders(): HasMany
    {
        return $this->hasMany(EsimOrder::class);
    }

    /**
     * العروض المرتبطة بهذه باقة eSIM (polymorphic many-to-many عبر promotables).
     */
    public function promotions(): BelongsToMany
    {
        return $this->belongsToMany(
            Promotion::class,
            'promotables',
            'promotable_id',
            'promotion_id'
        )->wherePivot('promotable_type', 'esim');
    }

    public function profit(): float
    {
        return round((float) $this->sell_price - (float) $this->final_cost, 2);
    }

    public function validityLabel(): string
    {
        return $this->validity_days ? ($this->validity_days === 7 ? '7 أيام' : "{$this->validity_days} يوم") : '—';
    }
}
