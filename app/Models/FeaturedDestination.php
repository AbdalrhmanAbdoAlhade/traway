<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class FeaturedDestination extends Model
{
    use HasTranslations;

    public const REGION_GULF = 'gulf';

    public const REGION_EUROPE = 'europe';

    public const REGION_ASIA = 'asia';

    public const REGION_ISLANDS = 'islands';

    protected $fillable = [
        'region',
        'name',
        'country',
        'country_code',
        'city',
        'description',
        'image_path',
        'destination_of_month',
        'has_visa',
        'has_esim',
        'from_price_cents',
        'target_screen',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'name' => 'array',
            'description' => 'array',
            'destination_of_month' => 'boolean',
            'has_visa' => 'boolean',
            'has_esim' => 'boolean',
            'from_price_cents' => 'integer',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function scopeVisible(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('sort_order')->orderBy('name');
    }
}
