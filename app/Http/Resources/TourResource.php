<?php

namespace App\Http\Resources;

use App\Models\Tour;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Tour
 */
class TourResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'organization_id' => $this->organization_id,
            'title' => $this->title,
            'description' => $this->description,
            'country_code' => $this->country_code,
            'destination_city' => $this->destination_city,
            'duration_minutes' => $this->duration_minutes,
            'group_size_max' => $this->group_size_max,
            'price_cents' => $this->price_cents,
            'child_price_cents' => $this->child_price_cents,
            'cover_image' => $this->cover_image,
            'gallery' => $this->gallery ?? [],
            'status' => $this->status,
            'rejection_reason' => $this->rejection_reason,
            'submitted_at' => $this->submitted_at?->toISOString(),
            'reviewed_at' => $this->reviewed_at?->toISOString(),
            'reviewed_by' => $this->reviewed_by,
            'rating_avg' => (float) $this->rating_avg,
            'rating_count' => (int) $this->rating_count,
            'published_at' => $this->published_at?->toISOString(),
            'itinerary' => $this->whenLoaded('itineraryDays', fn () => $this->itineraryDays->map(fn ($day) => [
                'day_number' => $day->day_number,
                'title' => $day->title,
                'description' => $day->description,
            ])->values()),
            'inclusions' => $this->whenLoaded('inclusions', fn () => $this->inclusions->map(fn ($item) => [
                'id' => $item->id,
                'label' => $item->label,
                'is_included' => $item->is_included,
                'sort_order' => $item->sort_order,
            ])->values()),
            'pickup_points' => $this->whenLoaded('pickupPoints', fn () => $this->pickupPoints->map(fn ($point) => [
                'id' => $point->id,
                'name' => $point->name,
                'latitude' => $point->latitude,
                'longitude' => $point->longitude,
            ])->values()),
            'departures' => $this->whenLoaded('slots', fn () => $this->slots->map(fn ($slot) => [
                'id' => $slot->id,
                'starts_at' => $slot->starts_at?->toISOString(),
                'capacity' => $slot->capacity,
                'remaining_seats' => $slot->remainingSeats(),
                'status' => $slot->status,
            ])->values()),
            'organization' => $this->whenLoaded('organization', fn () => new OrganizationResource($this->organization)),
            'reviews' => ReviewResource::collection($this->whenLoaded('reviews')),
        ];
    }
}
