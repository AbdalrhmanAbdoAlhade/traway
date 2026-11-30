<?php

namespace App\Http\Requests\Customer;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePreferencesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'locale'            => ['sometimes', 'required', 'in:ar,en'],
            'marketing_consent' => ['sometimes', 'boolean'],
        ];
    }
}رررررر
