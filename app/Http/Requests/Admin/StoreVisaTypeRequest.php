<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StoreVisaTypeRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required_without_all:name_ar,name_en', 'nullable', 'string', 'max:100'],
            'name_ar' => ['required_without_all:name,name_en', 'nullable', 'string', 'max:100'],
            'name_en' => ['nullable', 'string', 'max:100'],
            'price' => ['required', 'numeric', 'min:1'],
            'stay_days' => ['nullable', 'integer', 'min:1', 'max:365'],
            'processing_days_min' => ['nullable', 'integer', 'min:1'],
            'processing_days_max' => ['nullable', 'integer', 'min:1'],
            'entries' => ['required', 'in:single,multiple'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
