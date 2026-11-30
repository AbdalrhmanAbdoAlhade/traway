<?php

namespace App\Http\Requests\Customer;

use Illuminate\Foundation\Http\FormRequest;

class StoreTourBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'trip_id'      => ['required', 'integer', 'exists:trips,id'],
            'departure_id' => ['required', 'integer', 'exists:trip_departures,id'],
            'adults'       => ['required', 'integer', 'min:1', 'max:20'],
            'children'     => ['nullable', 'integer', 'min:0', 'max:20'],
            'traveler_id'  => ['nullable', 'integer', 'exists:customer_travelers,id'],
            'notes'        => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'trip_id'      => __('attributes.trip'),
            'departure_id' => __('attributes.departure'),
            'adults'       => __('attributes.adults'),
            'children'     => __('attributes.children'),
            'traveler_id'  => __('attributes.traveler'),
        ];
    }
}
