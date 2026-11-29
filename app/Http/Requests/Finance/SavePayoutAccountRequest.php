<?php

namespace App\Http\Requests\Finance;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SavePayoutAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'type' => ['sometimes', Rule::in(['bank', 'wallet'])],
            'label' => ['nullable', 'string', 'max:100'],
            'account_name' => ['required', 'string', 'max:150'],
            'account_number' => ['nullable', 'string', 'max:50'],
            'iban' => ['nullable', 'string', 'max:34'],
            'bank_name' => ['nullable', 'string', 'max:150'],
            'swift_code' => ['nullable', 'string', 'max:11'],
            'country_code' => ['nullable', 'string', 'size:2'],
            'currency' => ['sometimes', Rule::in(['USD'])],
            'is_default' => ['sometimes', 'boolean'],
        ];
    }
}
