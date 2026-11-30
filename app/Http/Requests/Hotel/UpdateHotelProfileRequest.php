<?php

namespace App\Http\Requests\Hotel;

use App\Models\HotelProfile;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateHotelProfileRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'string', 'max:150'],
            'star_rating' => ['sometimes', 'integer', 'min:1', 'max:5'],
            'city' => ['nullable', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:500'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'check_in_time' => ['nullable', 'date_format:H:i'],
            'check_out_time' => ['nullable', 'date_format:H:i'],
            'reception_phone' => ['nullable', 'string', 'max:30'],
            'description' => ['nullable', 'string', 'max:2000'],
            'cancellation_policy' => ['nullable', 'string', 'max:1000'],
            'amenities' => ['sometimes', 'array', 'max:' . count(HotelProfile::AMENITIES)],
            'amenities.*' => [Rule::in(array_keys(HotelProfile::AMENITIES))],
            'images' => ['sometimes', 'array', 'min:1', 'max:10'],
            'images.*' => ['image', 'max:4096'],
        ];
    }
}
