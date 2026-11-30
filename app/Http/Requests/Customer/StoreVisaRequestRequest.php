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
            'visa_type_id' => ['required', 'integer', 'exists:visa_types,id'],
            'traveler_id'  => ['nullable', 'integer', 'exists:customer_travelers,id'],
        ];
    }

    public function attributes(): array
    {
        return [
            'visa_type_id' => __('attributes.visa_type'),
            'traveler_id'  => __('attributes.traveler'),
        ];
    }
}
