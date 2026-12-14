<?php

namespace App\Http\Requests\Customer;

use Illuminate\Foundation\Http\FormRequest;

class ForgotPasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'login' => ['required', 'string', 'max:190'], // بريد أو هاتف
        ];
    }

    public function attributes(): array
    {
        return [
            'login' => __('attributes.login'),
        ];
    }
}
