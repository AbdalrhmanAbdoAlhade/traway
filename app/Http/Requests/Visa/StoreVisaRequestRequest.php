<?php

namespace App\Http\Requests\Visa;

use App\Enums\VisaType;
use App\Models\VisaRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;


class StoreVisaRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user();
    }

    public function rules(): array
    {
        return [
            'client_name' => ['required', 'string', 'max:150'],
            'client_email' => ['nullable', 'email', 'max:190'],
            'client_phone' => ['nullable', 'string', 'max:30'],
            'country_code' => ['required', Rule::in(array_keys(VisaRequest::SUPPORTED_COUNTRIES))],
            'visa_type_id' => ['nullable', 'exists:visa_types,id'],
            'visa_type' => ['required', Rule::enum(VisaType::class)],
            'validity_days' => ['nullable', 'integer', 'min:1', 'max:365'],
        ];
    }
}
