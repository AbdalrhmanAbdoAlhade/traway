<?php

namespace App\Http\Requests\Customer;

use Illuminate\Foundation\Http\FormRequest;

class StoreHotelBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'room_type_id'  => ['required', 'integer', 'exists:room_types,id'],
            'check_in'      => ['required', 'date', 'after_or_equal:today'],
            'check_out'     => ['required', 'date', 'after:check_in'],
            'adults'        => ['required', 'integer', 'min:1', 'max:10'],
            'children'      => ['nullable', 'integer', 'min:0', 'max:10'],
            'arrival_time'  => ['nullable', 'string', 'max:20'],
            'traveler_id'   => ['nullable', 'integer', 'exists:customer_travelers,id'],
            'notes'         => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'room_type_id' => __('attributes.room_type'),
            'check_in'     => __('attributes.check_in'),
            'check_out'    => __('attributes.check_out'),
            'adults'       => __('attributes.adults'),
            'children'     => __('attributes.children'),
        ];
    }
}
