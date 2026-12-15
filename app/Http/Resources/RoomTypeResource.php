<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RoomTypeResource extends JsonResource
{
    use LocalizesResource;

    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'name_i18n' => $this->whenAdmin($this->bilingualRaw('name')),
            'bed_type' => $this->bed_type,
            'bed_type_i18n' => $this->whenAdmin($this->bilingualRaw('bed_type')),
            'area_sqm' => $this->area_sqm,
            'max_adults' => $this->max_adults,
            'max_children' => $this->max_children,
            'total_rooms' => $this->total_rooms,
            'base_price' => (float) $this->base_price,
            'breakfast_included' => $this->breakfast_included,
            'image' => $this->image_path,
            'is_published' => $this->is_published,
            'capacity_summary' => $this->capacitySummary(),
            'price_label' => (app()->getLocale() === 'ar' ? 'من $' : 'From $')
                . rtrim(rtrim(number_format((float) $this->base_price, 2), '0'), '.')
                . (app()->getLocale() === 'ar' ? ' / ليلة' : ' / night'),
        ];
    }
}
