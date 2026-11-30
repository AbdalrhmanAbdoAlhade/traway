<?php

namespace App\Http\Requests\Customer;

use Illuminate\Foundation\Http\FormRequest;

class UpdateCustomerProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'         => ['sometimes', 'required', 'string', 'min:3', 'max:150'],
            'phone'        => ['sometimes', 'required', 'string', 'min:7', 'max:30'],
            'nationality'  => ['sometimes', 'nullable', 'string', 'max:80'],
            'country_code' => ['sometimes', 'nullable', 'string', 'size:2'],
            'city'         => ['sometimes', 'nullable', 'string', 'max:100'],
            'gender'       => ['sometimes', 'nullable', 'in:male,female,other'],
            'birth_date'   => ['sometimes', 'nullable', 'date', 'before:today'],
            'locale'       => ['sometimes', 'nullable', 'in:ar,en'],
        ];
    }

    public function attributes(): array
    {
        return [
            'name'        => __('attributes.name'),
            'phone'       => __('attributes.phone'),
            'nationality' => __('attributes.nationality'),
            'gender'      => __('attributes.gender'),
            'birth_date'  => __('attributes.birth_date'),
            'city'        => __('attributes.city'),
        ];
    }
}
