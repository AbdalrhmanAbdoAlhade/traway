<?php

namespace App\Http\Requests\Employee;

use App\Support\Permissions;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateEmployeeRoleRequest extends FormRequest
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
                'sometimes',
                'required',
                'array',
            ],

            'name.ar' => [
                'required_with:name',
                'string',
                'max:100',
            ],

            'name.en' => [
                'required_with:name',
                'string',
                'max:100',
            ],

            'permissions' => [
                'sometimes',
                'required',
                'array',
                function ($attribute, $value, $fail) {
                    if (!Permissions::isValidMatrix($value)) {
                        $fail(__('validation.custom.permissions.invalid'));
                    }
                },
            ],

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

    protected function prepareForValidation(): void
    {
        if (is_array($this->permissions)) {
            $this->merge([
                'permissions' => Permissions::normalize(
                    $this->permissions
                ),
            ]);
        }
    }
}
