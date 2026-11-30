<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class HotelBookingResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'reference' => $this->reference,
            'guest' => [
                'name' => $this->guest_name,
                'phone' => $this->guest_phone,
                'adults' => $this->adults,
                'children' => $this->children,
            ],
            'room_type' => $this->whenLoaded('roomType', fn () => ['id' => $this->roomType->id, 'name' => $this->roomType->name]),
            'room' => $this->whenLoaded('room', fn () => $this->room?->only(['id', 'number'])),
            'check_in' => $this->check_in->toDateString(),
            'check_out' => $this->check_out->toDateString(),
            'nights' => $this->nights,
            'total_amount' => (float) $this->total_amount,
            'source' => ['value' => $this->source->value, 'label' => $this->source->label()],
            'status' => ['value' => $this->status->value, 'label' => $this->status->label()],
            'arrival_time' => $this->arrival_time,
            'notes' => $this->notes,
        ];
    }
}
