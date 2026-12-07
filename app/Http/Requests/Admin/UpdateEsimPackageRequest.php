<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateEsimPackageRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'country' => ['sometimes', 'required', 'string', 'max:100'],
            'data_amount' => ['sometimes', 'required', 'string', 'max:30'],
            'validity_days' => ['sometimes', 'nullable', 'integer', 'min:1', 'max:365'],
            'unlimited' => ['sometimes', 'boolean'],
            'provider_cost' => ['sometimes', 'required', 'numeric', 'min:0'],
            'sell_price' => ['sometimes', 'nullable', 'numeric', 'min:0'],
            'is_published' => ['sometimes', 'boolean'],
            'coverage' => ['sometimes', 'nullable', 'string', 'max:150'],
            'speed' => ['sometimes', 'nullable', 'string', 'max:50'],
            'refund_policy' => ['sometimes', 'nullable', 'string', 'max:150'],
            'features' => ['sometimes', 'nullable', 'string', 'max:500'],
            'activation' => ['sometimes', 'nullable', 'string', 'max:150'],
        ];
    }
}
