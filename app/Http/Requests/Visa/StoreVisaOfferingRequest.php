<?php

namespace App\Http\Requests\Visa;

use Illuminate\Foundation\Http\FormRequest;

class StoreVisaOfferingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'visa_type_id' => ['required', 'integer', 'exists:visa_types,id'],
            'price' => ['required', 'numeric', 'min:1'],
            'processing_days_min' => ['nullable', 'integer', 'min:1', 'max:255'],
            'processing_days_max' => ['nullable', 'integer', 'min:1', 'max:255'],
            'is_active' => ['sometimes', 'boolean'],
            'documents' => ['sometimes', 'array', 'max:30'],
            'documents.*.name' => ['required_without_all:documents.*.name_ar,documents.*.name_en', 'nullable', 'string', 'max:100', 'distinct'],
            'documents.*.name_ar' => ['required_without_all:documents.*.name,documents.*.name_en', 'nullable', 'string', 'max:100'],
            'documents.*.name_en' => ['nullable', 'string', 'max:100'],
            'documents.*.code' => ['nullable', 'string', 'max:40', 'alpha_dash', 'distinct'],
            'documents.*.format' => ['required', 'in:PDF,JPG,PDF / JPG'],
            'documents.*.is_required' => ['sometimes', 'boolean'],
        ];
    }
}