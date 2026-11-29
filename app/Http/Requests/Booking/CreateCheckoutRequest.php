<?php

namespace App\Http\Requests\Booking;

use App\Services\Booking\PricingService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreateCheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'service' => ['required', 'string', Rule::in(PricingService::SERVICES)],
            'selection' => ['required', 'array'],
            'coupon_code' => ['nullable', 'string', 'max:50'],
            'idempotency_key' => ['nullable', 'string', 'max:100'],
        ];
    }
}
