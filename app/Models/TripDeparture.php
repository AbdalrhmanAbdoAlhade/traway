<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TripDeparture extends Model
{
    protected $fillable = ['trip_id', 'date', 'time', 'location', 'seats_total', 'seats_booked', 'status'];

    protected function casts(): array
    {
        return ['date' => 'date'];
    }

    public function trip(): BelongsTo
    {
        return $this->belongsTo(Trip::class);
    }

    public function bookings(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Booking::class, 'departure_id');
    }

    public function seatsAvailable(): int
    {
        return max(0, $this->seats_total - $this->seats_booked);
    }
}
