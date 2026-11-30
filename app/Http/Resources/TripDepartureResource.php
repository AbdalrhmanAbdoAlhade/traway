<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TripDepartureResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'date' => $this->date->toDateString(),
            'time' => $this->time,
            'location' => $this->location,
            'seats_total' => $this->seats_total,
            'seats_booked' => $this->seats_booked,
            'seats_available' => $this->seatsAvailable(),
            'status' => $this->status,
        ];
    }
}
