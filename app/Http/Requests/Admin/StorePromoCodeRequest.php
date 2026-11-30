<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePromoCodeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:30', 'regex:/^[A-Z0-9]+$/', 'unique:promo_codes,code'],
            'discount_percent' => ['required', 'integer', 'min:1', 'max:90'],
            'scope' => ['required', 'string', Rule::in(['first_booking', 'all', 'specific_service'])],
            'applies_to' => ['nullable', 'string', Rule::in(['trip', 'hotel', 'flight', 'visa', 'esim'])],
            'max_uses' => ['nullable', 'integer', 'min:1'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'is_active' => ['boolean'],
        ];
    }
}
