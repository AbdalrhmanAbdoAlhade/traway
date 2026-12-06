<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * قطاع رحلة. أوقات الإقلاع والوصول بتوقيت المطار المحلي،
 * وصيغة الـ cast بتحافظ على نفس الوقت من غير أي إزاحة أو حرف Z.
 */
class FlightBookingSegment extends Model
{
    protected $fillable = [
        'flight_booking_id', 'journey_index', 'segment_index',
        'provider_journey_key', 'provider_segment_key',
        'origin', 'destination', 'departure_at', 'arrival_at',
        'departure_terminal', 'arrival_terminal', 'flight_time_minutes', 'equipment',
        'operating_carrier_code', 'operating_flight_number',
        'marketing_carrier_code', 'marketing_flight_number',
        'cabin_code', 'rbd', 'price_class_name', 'fare_basis_code', 'fare_type',
        'rules_and_penalties', 'carry_on_baggage', 'check_in_baggage',
    ];

    protected $hidden = ['provider_journey_key', 'provider_segment_key'];

    protected function casts(): array
    {
        return [
            'journey_index' => 'integer',
            'segment_index' => 'integer',
            'flight_time_minutes' => 'integer',
            'departure_at' => 'datetime:Y-m-d\TH:i:s',
            'arrival_at' => 'datetime:Y-m-d\TH:i:s',
            'rules_and_penalties' => 'array',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(FlightBooking::class, 'flight_booking_id');
    }
}