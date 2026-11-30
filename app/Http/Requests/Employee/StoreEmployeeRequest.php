<?php

namespace App\Http\Requests\Employee;

use App\Support\Permissions;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreEmployeeRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user?->isAdmin() || $user?->isOwner();
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'employee_role_id' => ['required', 'exists:employee_roles,id'],
            // اختياري: تخصيص صلاحيات فوق الدور — لو مش موجودة بيرث الدور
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
