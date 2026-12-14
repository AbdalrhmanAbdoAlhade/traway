<?php

namespace App\Http\Requests\Customer;

use Illuminate\Foundation\Http\FormRequest;

class RegisterCustomerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'              => ['required', 'string', 'min:3', 'max:150'],
            'email'             => ['required', 'email:rfc', 'max:190'],
            'phone'             => ['required', 'string', 'min:7', 'max:30'],
            'password'          => ['required', 'string', 'min:8', 'max:64', 'confirmed'],
            'nationality'       => ['nullable', 'string', 'max:80'],
            'country_code'      => ['nullable', 'string', 'size:2'],
            'city'              => ['nullable', 'string', 'max:100'],
            'gender'            => ['nullable', 'in:male,female,other'],
            'birth_date'        => ['nullable', 'date', 'before:today'],
            'locale'            => ['nullable', 'in:ar,en'],
            'marketing_consent' => ['nullable', 'boolean'],
            'device_name'       => ['nullable', 'string', 'max:100'],
        ];
    }

    public function attributes(): array
    {
        return [
            'name'         => __('attributes.name'),
            'email'        => __('attributes.email'),
            'phone'        => __('attributes.phone'),
            'password'     => __('attributes.password'),
            'nationality'  => __('attributes.nationality'),
            'gender'       => __('attributes.gender'),
            'birth_date'   => __('attributes.birth_date'),
            'city'         => __('attributes.city'),
        ];
    }
}
