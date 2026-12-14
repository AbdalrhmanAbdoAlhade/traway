<?php

namespace App\Http\Requests\Customer;

use Illuminate\Foundation\Http\FormRequest;

class LoginCustomerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'login'       => ['required', 'string', 'max:190'], // بريد أو هاتف
            'password'    => ['required', 'string', 'min:8', 'max:64'],
            'device_name' => ['nullable', 'string', 'max:100'],
            'fcm_token'   => ['nullable', 'string', 'max:255'],
        ];
    }

    public function attributes(): array
    {
        return [
            'login'    => __('attributes.login'),
            'password' => __('attributes.password'),
        ];
    }
}
