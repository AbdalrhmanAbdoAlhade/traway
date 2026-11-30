<?php

namespace App\Http\Requests\Company;

use Illuminate\Foundation\Http\FormRequest;

class UpdateCompanyBankRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'bank_name' => ['nullable', 'string', 'max:150'],
            'account_name' => ['nullable', 'string', 'max:150'],
            'iban' => ['nullable', 'string', 'max:34'],
            'currency' => ['required', 'string', 'size:3'],
        ];
    }
}
