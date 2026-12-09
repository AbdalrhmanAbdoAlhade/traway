<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TripResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'type' => ['value' => $this->type->value, 'label' => $this->type->label()],
            'destination' => $this->destination,
            'duration' => $this->duration,
            'description' => $this->description,
            'adult_price' => (float) $this->adult_price,
            'child_price' => $this->child_price !== null ? (float) $this->child_price : null,
            'max_group_size' => $this->max_group_size,
            'commission_rate' => (float) $this->commission_rate,
            'net_price_per_adult' => $this->netPricePerAdult(),
            'inclusions' => $this->inclusions ?? [],
            'status' => ['value' => $this->status->value, 'label' => $this->status->label()],
            'published_at' => $this->published_at?->toIso8601String(),
            'cover_image' => $this->whenLoaded('images', fn () => $this->images->firstWhere('is_cover', true)?->path),
            'images' => TripImageResource::collection($this->whenLoaded('images')),
            'departures' => TripDepartureResource::collection($this->whenLoaded('departures')),
            'itineraries' => TripItineraryResource::collection($this->whenLoaded('itineraries')),
            'booked_seats' => $this->when(isset($this->id), fn () => $this->bookedSeats()),
            'total_seats' => $this->when(isset($this->id), fn () => $this->totalSeats()),
            'occupancy' => $this->when(isset($this->id), fn () => $this->occupancyPercent()),
                      'rejection_reason' => $this->rejection_reason,
          'region' => $this->region,
'meeting_time' => $this->meeting_time,
'free_cancellation_hours' => (int) $this->free_cancellation_hours,
        ];
    }
}
