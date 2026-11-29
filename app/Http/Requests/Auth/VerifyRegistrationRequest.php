<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class VerifyRegistrationRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'email' => ['required', 'email:rfc', 'max:255', 'exists:users,email'],
            'email_code' => ['required', 'string', 'size:6'],
            'phone_code' => ['nullable', 'string', 'size:6'],
            'device_name' => ['sometimes', 'string', 'max:100'],
        ];
    }
}
