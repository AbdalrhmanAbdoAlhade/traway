<?php

namespace App\Http\Requests\Employee;

use App\Support\Permissions;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateEmployeeRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user?->isAdmin() || $user?->isOwner();
    }

    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'employee_role_id' => ['sometimes', 'exists:employee_roles,id'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['array'],
            'permissions.*.*' => ['string', Rule::in(Permissions::ACTIONS)],
        ];
    }

    protected function prepareForValidation(): void
    {
        if (is_array($this->permissions)) {
            $this->merge(['permissions' => Permissions::normalize($this->permissions)]);
        }
    }
}
