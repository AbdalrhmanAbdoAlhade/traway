<?php

namespace App\Http\Requests\Customer;

use Illuminate\Foundation\Http\FormRequest;

class StoreVisaRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'visa_offering_id' => ['required', 'integer', 'exists:visa_offerings,id'],
            'traveler_id'      => ['nullable', 'integer', 'exists:customer_travelers,id'],
        ];
    }

    public function attributes(): array
    {
        return [
            'visa_offering_id' => __('attributes.visa_offering'),
            'traveler_id'      => __('attributes.traveler'),
        ];
    }
}