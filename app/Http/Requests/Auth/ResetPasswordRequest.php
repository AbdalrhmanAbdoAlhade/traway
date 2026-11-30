<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class ResetPasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

// ResetPasswordRequest.php
public function attributes(): array
{
    return [
        'email' => __('attributes.email'),
        'password' => __('attributes.password'),
    ];
}
}
