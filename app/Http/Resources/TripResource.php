<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TripResource extends JsonResource
{
    use LocalizesResource;

    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,

            // للعادي: اسم باللغة الحالية (string)
            // للأدمن: array {ar, en}
            'name'             => $this->localized('name'),
            'name_i18n'        => $this->whenAdmin($this->bilingualRaw('name')),

            'type' => [
                'value' => $this->type->value,
                'label' => $this->type->label(),
                'label_i18n' => $this->bothLocalesWhenAdmin(fn () => $this->type->label()),
            ],

            'destination'      => $this->localized('destination'),
            'destination_i18n' => $this->whenAdmin($this->bilingualRaw('destination')),

            'duration' => $this->duration,

            'description'      => $this->localized('description'),
            'description_i18n' => $this->whenAdmin($this->bilingualRaw('description')),

            'meeting_time'      => $this->localized('meeting_time'),
            'meeting_time_i18n' => $this->whenAdmin($this->bilingualRaw('meeting_time')),

            'adult_price' => (float) $this->adult_price,
            'child_price' => $this->child_price !== null ? (float) $this->child_price : null,
            'max_group_size' => $this->max_group_size,
            'commission_rate' => (float) $this->commission_rate,
            'net_price_per_adult' => $this->netPricePerAdult(),
            'inclusions' => $this->inclusions ?? [],

            'status' => [
                'value' => $this->status->value,
                'label' => $this->status->label(),
                'label_i18n' => $this->bothLocalesWhenAdmin(fn () => $this->status->label()),
            ],

            'published_at' => $this->published_at?->toIso8601String(),
            'cover_image' => $this->whenLoaded('images', fn () => $this->images->firstWhere('is_cover', true)?->path),
            'images' => TripImageResource::collection($this->whenLoaded('images')),
            'departures' => TripDepartureResource::collection($this->whenLoaded('departures')),
            'itineraries' => TripItineraryResource::collection($this->whenLoaded('itineraries')),
            'rejection_reason' => $this->rejection_reason,
            'region' => $this->region,
            'free_cancellation_hours' => (int) $this->free_cancellation_hours,
        ];
    }
}