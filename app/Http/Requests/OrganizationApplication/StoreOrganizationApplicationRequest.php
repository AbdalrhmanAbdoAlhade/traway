<?php

namespace App\Http\Requests\OrganizationApplication;

use App\Services\Organization\OrganizationService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreOrganizationApplicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Partner onboarding starts from the public landing page: no account
        // exists yet. Abuse is controlled by the route-level rate limiter.
        return true;
    }

    public function rules(): array
    {
        return [
            'type' => ['required', Rule::in(OrganizationService::CREATABLE_TYPES)],
            'business_name' => ['required', 'string', 'max:255'],
            'country_code' => ['nullable', 'string', 'size:2'],
            'city' => ['nullable', 'string', 'max:100'],
            'responsible_name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:32'],
            'email' => ['required', 'email', 'max:255'],
            'terms_accepted' => ['required', 'accepted'],
        ];
    }
}
