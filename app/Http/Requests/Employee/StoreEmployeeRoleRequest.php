<?php

namespace App\Http\Requests\Employee;

use App\Models\EmployeeRole;
use App\Support\Permissions;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreEmployeeRoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user?->isAdmin() || $user?->isOwner();
    }

    public function rules(): array
    {
        return [
            'name' => [
                'required',
                'array',
            ],

            'name.ar' => [
                'required',
                'string',
                'max:100',
            ],

            'name.en' => [
                'required',
                'string',
                'max:100',
            ],

            'permissions' => [
                'required',
                'array',
                function ($attribute, $value, $fail) {
                    if (! Permissions::isValidMatrix($value)) {
                        $fail(__('validation.custom.permissions.invalid'));
                    }
                },
            ],
'modules' => ['array', Rule::in(['employees', 'roles', 'trips', 'bookings', 'visas', 'settings', 'dashboard'])],
            'permissions.*' => [
                'array',
            ],

            'permissions.*.*' => [
                'string',
                Rule::in(Permissions::ACTIONS),
            ],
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

            'name.ar.required' => __('validation.required', [
                'attribute' => __('attributes.role_name_ar'),
            ]),

            'name.ar.string' => __('validation.string', [
                'attribute' => __('attributes.role_name_ar'),
            ]),

            'name.ar.max' => __('validation.max.string', [
                'attribute' => __('attributes.role_name_ar'),
                'max' => 100,
            ]),

            'name.en.required' => __('validation.required', [
                'attribute' => __('attributes.role_name_en'),
            ]),

            'name.en.string' => __('validation.string', [
                'attribute' => __('attributes.role_name_en'),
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

    protected function prepareForValidation(): void
    {
        if (is_array($this->permissions)) {
            $this->merge([
                'permissions' => Permissions::normalize($this->permissions),
            ]);
        }
    }
}
