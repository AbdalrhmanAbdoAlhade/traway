<?php

namespace App\Http\Requests\Admin;

use App\Enums\PartnerType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePartnerRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'type' => ['required', Rule::enum(PartnerType::class)],
            'name' => ['required_without_all:name_ar,name_en', 'nullable', 'string', 'max:150'],
            'name_ar' => ['required_without_all:name,name_en', 'nullable', 'string', 'max:150'],
            'name_en' => ['nullable', 'string', 'max:150'],
            'city' => ['nullable', 'string', 'max:100'],
            'city_ar' => ['nullable', 'string', 'max:100'],
            'city_en' => ['nullable', 'string', 'max:100'],
            'commission_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'contact_name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
        ];
    }
}
