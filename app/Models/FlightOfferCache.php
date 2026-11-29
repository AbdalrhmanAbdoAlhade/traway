<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FlightOfferCache extends Model
{
    protected $table = 'flight_offers_cache';

    protected $fillable = [
        'search_hash',
        'payload',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'expires_at' => 'datetime',
        ];
    }
}
