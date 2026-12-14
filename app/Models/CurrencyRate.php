<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * rate = كم quote_currency يساوي وحدة واحدة من base_currency (1 EGP = 0.0185 USD).
 */
class CurrencyRate extends Model
{
    protected $fillable = [
        'base_currency', 'quote_currency', 'rate', 'is_active', 'effective_from', 'note',
    ];

    protected function casts(): array
    {
        return [
            'rate' => 'decimal:8',
            'is_active' => 'boolean',
            'effective_from' => 'datetime',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /** أحدث سعر نشط للزوج المطلوب، أو null لو مفيش. */
    public static function current(string $base, string $quote): ?self
    {
        return static::query()
            ->active()
            ->where('base_currency', strtoupper($base))
            ->where('quote_currency', strtoupper($quote))
            ->orderByDesc('effective_from')
            ->orderByDesc('id')
            ->first();
    }
}