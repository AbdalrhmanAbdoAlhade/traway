<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

  public function attributes(): array
{
    return [
        'account_type' => __('attributes.account_type'),
        'email' => __('attributes.email'),
        'password' => __('attributes.password'),
    ];
}
}
