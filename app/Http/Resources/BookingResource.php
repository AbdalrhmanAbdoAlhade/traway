<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BookingResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'reference' => $this->reference,
            'trip_id' => $this->trip_id,
            'trip' => $this->whenLoaded('trip', fn () => ['id' => $this->trip->id, 'name' => $this->trip->name, 'destination' => $this->trip->destination]),
            'departure' => $this->whenLoaded('departure', fn () => ['id' => $this->departure?->id, 'date' => $this->departure?->date->toDateString(), 'time' => $this->departure?->time, 'location' => $this->departure?->location]),
            'client_name' => $this->client_name,
            'client_phone' => $this->client_phone,
            'client_email' => $this->client_email,
            'adults' => $this->adults,
            'children' => $this->children,
            'total_amount' => (float) $this->total_amount,
            'status' => ['value' => $this->status->value, 'label' => $this->status->label()],
            'notes' => $this->notes,
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }
}
