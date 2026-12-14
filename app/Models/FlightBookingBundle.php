<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FlightBookingBundle extends Model
{
    protected $fillable = [
        'flight_booking_id', 'journey_index', 'provider_journey_key',
        'bundle_code', 'bundle_name', 'included_services', 'bundle_prices',
        'currency', 'total_amount',
    ];

    protected $hidden = ['provider_journey_key'];

    protected function casts(): array
    {
        return [
            'journey_index' => 'integer',
            'included_services' => 'array',
            'bundle_prices' => 'array',
            'total_amount' => 'decimal:3',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(FlightBooking::class, 'flight_booking_id');
    }
}