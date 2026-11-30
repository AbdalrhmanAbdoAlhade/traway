<?php

namespace App\Http\Requests\Customer;

use Illuminate\Foundation\Http\FormRequest;

class ResetPasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'login'    => ['required', 'string', 'max:190'], // بريد أو هاتف
            'code'     => ['required', 'string', 'size:6'],
            'password' => ['required', 'string', 'min:8', 'max:64', 'confirmed'],
        ];
    }

    public function attributes(): array
    {
        return [
            'login'    => __('attributes.login'),
            'code'     => __('attributes.otp_code'),
            'password' => __('attributes.password'),
        ];
    }
}
