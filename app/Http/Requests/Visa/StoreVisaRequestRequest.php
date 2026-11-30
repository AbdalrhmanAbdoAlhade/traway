<?php

namespace App\Http\Requests\Visa;

use App\Enums\VisaType;
use App\Models\VisaRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreVisaRequestRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'client_name' => ['required', 'string', 'max:150'],
            'country_code' => ['required', Rule::in(array_keys(VisaRequest::SUPPORTED_COUNTRIES))],
            'visa_type' => ['required', Rule::enum(VisaType::class)],
            'validity_days' => ['nullable', 'integer', 'min:1', 'max:365'],
        ];
    }
}
