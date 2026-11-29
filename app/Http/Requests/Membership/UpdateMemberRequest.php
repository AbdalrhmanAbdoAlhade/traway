<?php

namespace App\Http\Requests\Membership;

use Illuminate\Foundation\Http\FormRequest;

class UpdateMemberRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Permission is enforced in MembershipService (employees.update).
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'job_title' => ['sometimes', 'nullable', 'string', 'max:100'],
            'shift' => ['sometimes', 'nullable', 'string', 'max:100'],
        ];
    }
}
