<?php

namespace App\Http\Requests\PartnerRequest;

use App\Enums\PartnerType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePartnerRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $file = ['file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'];

        return [
            'type' => ['required', Rule::enum(PartnerType::class)],
            'business_name' => ['required', 'string', 'max:150'],
            'city' => ['required', 'string', 'max:100'],
            'contact_name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', 'max:30'],
            'email' => [
                'required',
                'email',
                'max:190',
                Rule::unique('users', 'email'),
                Rule::unique('partner_requests', 'email')->where('status', 'pending'),
            ],
            'documents' => ['required', 'array'],
            'documents.commercial_register' => ['required', ...$file],
            'documents.tax_card' => ['required', ...$file],
            'documents.tourism_license' => [
                Rule::requiredIf($this->input('type') === PartnerType::TourismCompany->value),
                'nullable',
                ...$file,
            ],
            'documents.hotel_license' => [
                Rule::requiredIf($this->input('type') === PartnerType::Hotel->value),
                'nullable',
                ...$file,
            ],
            'accept_terms' => ['required', 'accepted'],
        ];
    }

    public function messages(): array
    {
        return [
            'email.unique' => 'هذا البريد مستخدم بالفعل أو لديه طلب قيد المراجعة.',
            'accept_terms.accepted' => 'يجب الموافقة على شروط الشراكة وسياسة الخصوصية.',
        ];
    }
}
