<?php

namespace App\Http\Requests\Customer;

use Illuminate\Foundation\Http\FormRequest;

class StoreCustomerTravelerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'full_name'             => ['required_without_all:name_ar,name_en', 'nullable', 'string', 'min:3', 'max:150'],
            'name_ar'               => ['required_without_all:full_name,name_en', 'nullable', 'string', 'max:150'],
            'name_en'               => ['nullable', 'string', 'max:150'],
            'id_type'               => ['required', 'in:national_id,passport,iqama'],
            'id_number'             => ['required', 'string', 'min:5', 'max:50'],
            'nationality'           => ['nullable', 'string', 'max:80'],
            'gender'                => ['nullable', 'in:male,female,other'],
            'birth_date'            => ['nullable', 'date', 'before:today'],
            'relationship'          => ['nullable', 'in:self,spouse,child,parent,sibling,relative,friend,other'],
            'passport_number'       => ['nullable', 'string', 'max:50'],
            'passport_issuer'       => ['nullable', 'string', 'max:80'],
            'passport_issue_date'   => ['nullable', 'date', 'before_or_equal:today'],
            'passport_expiry_date'  => ['nullable', 'date', 'after:today'],
            'phone'                 => ['nullable', 'string', 'max:30'],
            'email'                 => ['nullable', 'email:rfc', 'max:190'],
            'photo_path'            => ['nullable', 'string', 'max:255'],
            'notes'                 => ['nullable', 'string', 'max:500'],
            'is_primary'            => ['nullable', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'full_name'            => __('attributes.full_name'),
            'id_type'              => __('attributes.id_type'),
            'id_number'            => __('attributes.id_number'),
            'nationality'          => __('attributes.nationality'),
            'gender'               => __('attributes.gender'),
            'birth_date'           => __('attributes.birth_date'),
            'relationship'         => __('attributes.relationship'),
            'passport_number'      => __('attributes.passport_number'),
            'passport_expiry_date' => __('attributes.passport_expiry_date'),
        ];
    }
}
