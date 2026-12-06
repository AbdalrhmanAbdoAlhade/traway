<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** تفصيل السعر لكل نوع راكب بعملة المزوّد (الجنيه). */
class FlightBookingFare extends Model
{
    protected $fillable = [
        'flight_booking_id', 'passenger_type_code', 'number_of_passengers', 'currency',
        'total_amount', 'base_amount', 'taxes_amount', 'discount_amount',
        'before_discount_amount', 'service_charge_amount', 'taxes_and_fees',
    ];

    protected function casts(): array
    {
        return [
            'number_of_passengers' => 'integer',
            'total_amount' => 'decimal:3',
            'base_amount' => 'decimal:3',
            'taxes_amount' => 'decimal:3',
            'discount_amount' => 'decimal:3',
            'before_discount_amount' => 'decimal:3',
            'service_charge_amount' => 'decimal:3',
            'taxes_and_fees' => 'array',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(FlightBooking::class, 'flight_booking_id');
    }
}