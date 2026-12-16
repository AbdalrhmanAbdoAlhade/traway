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
            // الحقول القديمة تبقى مدعومة، وممكن بدلها حقول اللغة الصريحة.
            'business_name' => ['required_without_all:business_name_ar,business_name_en', 'nullable', 'string', 'max:150'],
            'business_name_ar' => ['nullable', 'string', 'max:150'],
            'business_name_en' => ['nullable', 'string', 'max:150'],
            'city' => ['required_without_all:city_ar,city_en', 'nullable', 'string', 'max:100'],
            'city_ar' => ['nullable', 'string', 'max:100'],
            'city_en' => ['nullable', 'string', 'max:100'],
            'contact_name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', 'max:30'],
            'email' => [
                'required',
                'email',
                'max:190',
                Rule::unique('users', 'email'),
                Rule::unique('partner_requests', 'email')->where('status', 'pending'),
            ],
          'cover_image' => [
    'required',
    'image',
    'mimes:jpg,jpeg,png,webp',
    'max:5120',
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
            'email.unique' => __('messages.partner_request_email_unique'),
            'accept_terms.accepted' => __('messages.partner_request_terms_required'),
        ];
    }

    public function attributes(): array
    {
        return [
            'type' => __('attributes.type'),
            'business_name' => __('attributes.business_name'),
            'business_name_ar' => __('attributes.business_name') . ' (ar)',
            'business_name_en' => __('attributes.business_name') . ' (en)',
            'city' => __('attributes.city'),
            'city_ar' => __('attributes.city') . ' (ar)',
            'city_en' => __('attributes.city') . ' (en)',
            'contact_name' => __('attributes.contact_name'),
            'phone' => __('attributes.phone'),
            'email' => __('attributes.email'),
            'accept_terms' => __('attributes.accept_terms'),
            'documents' => __('attributes.documents'),
            'documents.commercial_register' => __('attributes.documents.commercial_register'),
            'documents.tax_card' => __('attributes.documents.tax_card'),
            'documents.tourism_license' => __('attributes.documents.tourism_license'),
            'documents.hotel_license' => __('attributes.documents.hotel_license'),
        ];
    }
}
