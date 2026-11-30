<?php

namespace App\Http\Requests\Customer;

use Illuminate\Foundation\Http\FormRequest;

class UpdateCustomerTravelerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        // مثل الإنشاء لكن all sometimes (للسماح بتحديث جزئي)
        return [
            'full_name'             => ['sometimes', 'required', 'string', 'min:3', 'max:150'],
            'name_ar'               => ['sometimes', 'nullable', 'string', 'max:150'],
            'name_en'               => ['sometimes', 'nullable', 'string', 'max:150'],
            'id_type'               => ['sometimes', 'required', 'in:national_id,passport,iqama'],
            'id_number'             => ['sometimes', 'required', 'string', 'min:5', 'max:50'],
            'nationality'           => ['sometimes', 'nullable', 'string', 'max:80'],
            'gender'                => ['sometimes', 'nullable', 'in:male,female,other'],
            'birth_date'            => ['sometimes', 'nullable', 'date', 'before:today'],
            'relationship'          => ['sometimes', 'nullable', 'in:self,spouse,child,parent,sibling,relative,friend,other'],
            'passport_number'       => ['sometimes', 'nullable', 'string', 'max:50'],
            'passport_issuer'       => ['sometimes', 'nullable', 'string', 'max:80'],
            'passport_issue_date'   => ['sometimes', 'nullable', 'date', 'before_or_equal:today'],
            'passport_expiry_date'  => ['sometimes', 'nullable', 'date', 'after:today'],
            'phone'                 => ['sometimes', 'nullable', 'string', 'max:30'],
            'email'                 => ['sometimes', 'nullable', 'email:rfc', 'max:190'],
            'photo_path'            => ['sometimes', 'nullable', 'string', 'max:255'],
            'notes'                 => ['sometimes', 'nullable', 'string', 'max:500'],
            'is_primary'            => ['sometimes', 'boolean'],
        ];
    }
}
