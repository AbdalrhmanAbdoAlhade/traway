<?php

namespace App\Http\Requests\Admin;

use App\Services\Organization\OrganizationService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePartnerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'type' => ['required', Rule::in(OrganizationService::CREATABLE_TYPES)],
            'business_name' => ['required', 'string', 'max:255'],
            'legal_name' => ['nullable', 'string', 'max:255'],
            'owner_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'country_code' => [
                'nullable',
                'string',
                'size:2',
                Rule::exists('countries', 'code')->where(fn ($query) => $query->where('is_active', true)),
            ],
            'city' => ['nullable', 'string', 'max:100'],
            'commission_rate_bp' => ['nullable', 'integer', 'min:0', 'max:10000'],
            'services' => ['sometimes', 'array', 'max:3'],
            'services.*' => ['string', Rule::in(\App\Models\OrganizationService::ALL)],
            'visa_country_ids' => ['sometimes', 'array', 'max:250'],
            'visa_country_ids.*' => ['integer', 'exists:countries,id'],
        ];
    }
}
