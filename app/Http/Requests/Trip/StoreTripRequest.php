<?php

namespace App\Http\Requests\Trip;

use App\Enums\TripStatus;
use App\Enums\TripType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTripRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required_without_all:name_ar,name_en', 'nullable', 'string', 'max:150'],
            'name_ar' => ['required_without_all:name,name_en', 'nullable', 'string', 'max:150'],
            'name_en' => ['nullable', 'string', 'max:150'],
            'type' => ['required', Rule::enum(TripType::class)],
            'destination' => ['required_without_all:destination_ar,destination_en', 'nullable', 'string', 'max:150'],
            'destination_ar' => ['required_without_all:destination,destination_en', 'nullable', 'string', 'max:150'],
            'destination_en' => ['nullable', 'string', 'max:150'],
            'region' => ['nullable', 'string', 'max:60'],
            'duration' => ['required', 'string', 'max:50'],
            'meeting_time' => ['nullable', 'string', 'max:100'],
            'meeting_time_ar' => ['nullable', 'string', 'max:100'],
            'meeting_time_en' => ['nullable', 'string', 'max:100'],
            'free_cancellation_hours' => ['nullable', 'integer', 'min:0', 'max:720'],
            'description' => ['nullable', 'string', 'max:2000'],
            'description_ar' => ['nullable', 'string', 'max:2000'],
            'description_en' => ['nullable', 'string', 'max:2000'],
            'adult_price' => ['required', 'numeric', 'min:0'],
            'child_price' => ['nullable', 'numeric', 'min:0'],
            'max_group_size' => ['required', 'integer', 'min:1', 'max:200'],
            'inclusions' => ['nullable', 'array', 'max:20'],
            'inclusions.*' => ['string', 'max:100'],

            'images' => ['required', 'array', 'min:1', 'max:10'],
            'images.*' => ['image', 'max:4096'],

            'departures' => ['required', 'array', 'min:1', 'max:30'],
            'departures.*.date' => ['required', 'date'],
            'departures.*.time' => ['required', 'date_format:H:i'],
            'departures.*.location' => ['required', 'string', 'max:150'],
            'departures.*.seats_total' => ['required', 'integer', 'min:1', 'max:200'],

            'itineraries' => ['nullable', 'array', 'max:50'],
            'itineraries.*.day' => ['required', 'integer', 'min:1', 'max:30'],
            'itineraries.*.time' => ['nullable', 'date_format:H:i'],
            'itineraries.*.title' => ['required_without:itineraries.*.title_ar', 'nullable', 'string', 'max:150'],
            'itineraries.*.title_ar' => ['required_without:itineraries.*.title', 'nullable', 'string', 'max:150'],
            'itineraries.*.title_en' => ['nullable', 'string', 'max:150'],
            'itineraries.*.description' => ['nullable', 'string', 'max:500'],
            'itineraries.*.description_ar' => ['nullable', 'string', 'max:500'],
            'itineraries.*.description_en' => ['nullable', 'string', 'max:500'],

            'status' => ['sometimes', Rule::enum(TripStatus::class)],
        ];
    }
}