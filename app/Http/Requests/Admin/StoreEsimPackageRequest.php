<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StoreEsimPackageRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'country' => ['required', 'string', 'max:100'],
            'data_amount' => ['required', 'string', 'max:30'],
            'validity_days' => ['nullable', 'integer', 'min:1', 'max:365'],
            'unlimited' => ['sometimes', 'boolean'],
            'provider_cost' => ['required', 'numeric', 'min:0'],
            'sell_price' => ['nullable', 'numeric', 'min:0'],
            'coverage' => ['nullable', 'string', 'max:150'],
            'speed' => ['nullable', 'string', 'max:50'],
            'refund_policy' => ['nullable', 'string', 'max:150'],
            'features' => ['nullable', 'string', 'max:500'],
            'activation' => ['nullable', 'string', 'max:150'],
        ];
    }
}
