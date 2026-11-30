<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class HotelProfileResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'partner_id' => $this->partner_id,
            'name' => $this->name,
            'star_rating' => $this->star_rating,
            'city' => $this->city,
            'address' => $this->address,
            'location' => ['latitude' => $this->latitude, 'longitude' => $this->longitude],
            'check_in_time' => $this->check_in_time,
            'check_out_time' => $this->check_out_time,
            'reception_phone' => $this->reception_phone,
            'description' => $this->description,
            'cancellation_policy' => $this->cancellation_policy,
            'amenities' => $this->amenities ?? [],
            'amenity_labels' => $this->amenityLabels(),
            'is_published' => $this->is_published,
            'published_at' => $this->published_at?->toIso8601String(),
            'images' => $this->whenLoaded('images', fn () => $this->images->map(fn ($img) => [
                'id' => $img->id, 'path' => $img->path, 'is_cover' => $img->is_cover,
            ])),
        ];
    }
}
