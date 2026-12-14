<?php

namespace App\Http\Requests\Customer;

use Illuminate\Foundation\Http\FormRequest;

class StoreEsimOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'esim_package_id' => ['required', 'integer', 'exists:esim_packages,id'],
            'traveler_id'     => ['nullable', 'integer', 'exists:customer_travelers,id'],
            'coupon_code'     => ['nullable', 'string', 'max:30'],
        ];
    }

    public function attributes(): array
    {
        return [
            'esim_package_id' => __('attributes.esim_package'),
            'traveler_id'     => __('attributes.traveler'),
            'coupon_code'     => __('attributes.coupon_code'),
        ];
    }
}