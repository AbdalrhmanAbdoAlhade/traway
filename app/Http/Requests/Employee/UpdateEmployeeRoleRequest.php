<?php

namespace App\Http\Requests\Employee;

use App\Support\Permissions;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use App\Enums\EmployeeRoleType;


class UpdateEmployeeRoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && (
            $user->isAdmin()
            || $user->isOwner()
            || ($user->isAdminStaff() && $user->hasPermission('roles', 'edit'))
        );
    }

      public function rules(): array
{
    return [
        // الفرونت بيبعته مع الـ PUT. بنقبله ونتجاهله: الـ Service بتعمل unset له
        // لأن تغيير نوع دور فيه موظفين ممكن يبوّظ الإسناد.
        'type' => ['sometimes', 'nullable', Rule::enum(EmployeeRoleType::class)],
        'name' => ['sometimes', 'required', 'array'],
        'name.ar' => ['required_with:name', 'string', 'max:100'],
        'name.en' => ['required_with:name', 'string', 'max:100'],
        'permissions' => [
            'sometimes',
            'required',
            'array',
            function ($attribute, $value, $fail) {
                if (! Permissions::isValidMatrix($value)) {
                    $fail(__('validation.custom.permissions.invalid'));
                }
            },
        ],
        'permissions.*' => ['array'],
        'permissions.*.*' => ['string', Rule::in(Permissions::ACTIONS)],
    ];
}

    public function messages(): array
    {
        return [
            'name.required' => __('validation.required', [
                'attribute' => __('attributes.role_name'),
            ]),

            'name.array' => __('validation.array', [
                'attribute' => __('attributes.role_name'),
            ]),

            'name.ar.required_with' => __('validation.required', [
                'attribute' => __('attributes.role_name_ar'),
            ]),

            'name.en.required_with' => __('validation.required', [
                'attribute' => __('attributes.role_name_en'),
            ]),

            'name.ar.max' => __('validation.max.string', [
                'attribute' => __('attributes.role_name_ar'),
                'max' => 100,
            ]),

            'name.en.max' => __('validation.max.string', [
                'attribute' => __('attributes.role_name_en'),
                'max' => 100,
            ]),

            'permissions.required' => __('validation.custom.permissions.required'),

            'permissions.array' => __('validation.array', [
                'attribute' => __('attributes.permissions'),
            ]),
        ];
    }

}
