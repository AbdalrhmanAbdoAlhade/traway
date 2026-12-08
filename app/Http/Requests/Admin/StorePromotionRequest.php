<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePromotionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:200'],
            'service' => ['required', 'string', Rule::in(['trip', 'hotel', 'flight', 'visa', 'esim', 'package'])],
            'destination' => ['nullable', 'string', 'max:100'],
            'discount_percent' => ['required', 'integer', 'min:1', 'max:90'],
            'image_path' => ['nullable', 'string', 'max:255'],
            'is_featured' => ['boolean'],
            'is_active' => ['boolean'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],

            // الكيانات المرتبطة بالعرض (اختياري — فاضي = عرض عام)
            'promotables' => ['nullable', 'array'],
            'promotables.*.type' => ['required_with:promotables', 'in:trip,hotel,package,esim'],
            'promotables.*.id' => ['required_with:promotables', 'integer', 'min:1'],
        ];
    }
}
