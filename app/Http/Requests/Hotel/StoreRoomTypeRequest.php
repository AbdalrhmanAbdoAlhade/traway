<?php

namespace App\Http\Requests\Hotel;

use Illuminate\Foundation\Http\FormRequest;

class StoreRoomTypeRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required_without_all:name_ar,name_en', 'nullable', 'string', 'max:100'],
            'name_ar' => ['required_without_all:name,name_en', 'nullable', 'string', 'max:100'],
            'name_en' => ['nullable', 'string', 'max:100'],
            'bed_type' => ['nullable', 'string', 'max:100'],
            'bed_type_ar' => ['nullable', 'string', 'max:100'],
            'bed_type_en' => ['nullable', 'string', 'max:100'],
            'area_sqm' => ['nullable', 'integer', 'min:5', 'max:2000'],
            'max_adults' => ['required', 'integer', 'min:1', 'max:10'],
            'max_children' => ['nullable', 'integer', 'min:0', 'max:10'],
            'total_rooms' => ['required', 'integer', 'min:1', 'max:500'],
            'base_price' => ['required', 'numeric', 'min:1'],
            'breakfast_included' => ['sometimes', 'boolean'],
            'image' => ['nullable', 'image', 'max:4096'],
        ];
    }
}
