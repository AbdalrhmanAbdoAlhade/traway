<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TripItineraryResource extends JsonResource
{
    use LocalizesResource;

    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'day' => $this->day,
            'time' => $this->time,

            'title' => $this->localized('title'),
            'title_i18n' => $this->whenAdmin($this->bilingualRaw('title')),

            'description' => $this->localized('description'),
            'description_i18n' => $this->whenAdmin($this->bilingualRaw('description')),

            'sort_order' => $this->sort_order,
        ];
    }
}