<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TripItineraryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id, 'day' => $this->day, 'time' => $this->time,
            'title' => $this->title, 'description' => $this->description, 'sort_order' => $this->sort_order,
        ];
    }
}
