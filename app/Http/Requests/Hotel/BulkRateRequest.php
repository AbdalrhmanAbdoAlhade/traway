<?php

namespace App\Http\Requests\Hotel;

use Illuminate\Foundation\Http\FormRequest;

class BulkRateRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'dates' => ['required', 'array', 'min:1', 'max:60'],
            'dates.*' => ['required', 'date'],
            'action' => ['required', 'in:increase,decrease,close,open,holiday,set_price'],
            'value' => ['nullable', 'numeric', 'min:1', 'max:10000'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->sometimes('value', 'required', fn () => in_array(
            $this->input('action'), ['increase', 'decrease', 'set_price'], true
        ));
    }
}
