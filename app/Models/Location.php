<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Location extends Model
{
    public const TYPE_CITY = 'city';

    public const TYPE_AIRPORT = 'airport';

    protected $fillable = [
        'type',
        'city',
        'country',
        'country_code',
        'airport',
        'iata',
        'is_popular',
        'search_count',
    ];

    protected function casts(): array
    {
        return [
            'is_popular' => 'boolean',
            'search_count' => 'integer',
        ];
    }

    public function scopePopular(Builder $query): Builder
    {
        return $query->where('is_popular', true)->orderByDesc('search_count')->orderBy('city');
    }
}
