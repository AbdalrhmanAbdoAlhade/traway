<?php

namespace App\Http\Requests\PartnerRequest;

use Illuminate\Foundation\Http\FormRequest;

class RejectPartnerRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'reason' => ['required', 'string', 'max:1000'],
        ];
    }
}
