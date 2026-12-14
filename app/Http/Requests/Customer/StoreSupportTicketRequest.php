<?php

namespace App\Http\Requests\Customer;

use Illuminate\Foundation\Http\FormRequest;

class StoreSupportTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'subject'      => ['required', 'string', 'min:5', 'max:200'],
            'description'  => ['required', 'string', 'min:10', 'max:5000'],
            'category'     => ['nullable', 'in:general,booking,payment,visa,hotel,trip,esim,account,refund'],
            'priority'     => ['nullable', 'in:low,normal,high,urgent'],
            'related_type' => ['nullable', 'string', 'max:100'],
            'related_id'   => ['nullable', 'integer'],
            'attachment_path' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function attributes(): array
    {
        return [
            'subject'     => __('attributes.subject'),
            'description' => __('attributes.description'),
            'category'    => __('attributes.category'),
            'priority'    => __('attributes.priority'),
        ];
    }
}
