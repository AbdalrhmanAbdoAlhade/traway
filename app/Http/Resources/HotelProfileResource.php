<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class HotelProfileResource extends JsonResource
{
    use LocalizesResource;

    public function toArray(Request $request): array
    {
        return [
            'partner_id' => $this->partner_id,
            'name' => $this->name,
            'name_i18n' => $this->whenAdmin($this->bilingualRaw('name')),
            'star_rating' => $this->star_rating,
            'city' => $this->city,
            'city_i18n' => $this->whenAdmin($this->bilingualRaw('city')),
            'address' => $this->address,
            'address_i18n' => $this->whenAdmin($this->bilingualRaw('address')),
            'location' => ['latitude' => $this->latitude, 'longitude' => $this->longitude],
            'check_in_time' => $this->check_in_time,
            'check_out_time' => $this->check_out_time,
            'reception_phone' => $this->reception_phone,
            'description' => $this->description,
            'description_i18n' => $this->whenAdmin($this->bilingualRaw('description')),
            'cancellation_policy' => $this->cancellation_policy,
            'cancellation_policy_i18n' => $this->whenAdmin($this->bilingualRaw('cancellation_policy')),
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
