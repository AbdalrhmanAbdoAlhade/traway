<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class FlightBookingPassenger extends Model
{
    protected $fillable = [
        'flight_booking_id', 'customer_traveler_id',
        'pax_ref', 'passenger_type_code', 'title', 'gender',
        'first_name', 'middle_name', 'last_name', 'birth_date',
        'nationality_country_code', 'residence_country_code',
        'parent_passenger_id',
        'doc_type', 'doc_number', 'doc_expiration_date', 'doc_issuance_date',
        'doc_birth_country_code', 'doc_nationality_country_code', 'doc_issuance_country_code',
        'contact_email', 'phone_dialing_code', 'phone_number', 'phone_type',
        'address_country_code', 'address_city_code', 'address_line1', 'address_line2',
        'ticket_number', 'ticket_carrier_code',
    ];

    /** رقم الجواز مشفّر في الداتابيز ومخفي من أي JSON. */
    protected $hidden = ['doc_number'];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date:Y-m-d',
            'doc_expiration_date' => 'date:Y-m-d',
            'doc_issuance_date' => 'date:Y-m-d',
            'doc_number' => 'encrypted',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(FlightBooking::class, 'flight_booking_id');
    }

    public function traveler(): BelongsTo
    {
        return $this->belongsTo(CustomerTraveler::class, 'customer_traveler_id');
    }

    /** البالغ المسؤول عن الرضيع. */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_passenger_id');
    }

    /** الرضيع المرتبط بهذا البالغ. */
    public function infant(): HasOne
    {
        return $this->hasOne(self::class, 'parent_passenger_id');
    }

    public function fullName(): string
    {
        return trim(implode(' ', array_filter([$this->first_name, $this->middle_name, $this->last_name])));
    }
}