<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class ForgotPasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

  // ForgotPasswordRequest.php
public function attributes(): array
{
    return [
        'email' => __('attributes.email'),
    ];
}
}
