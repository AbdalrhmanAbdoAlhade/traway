<?php

namespace App\Http\Requests\Trip;

use Illuminate\Foundation\Http\FormRequest;

class UpdateTripRequest extends FormRequest
{
    public function rules(): array
    {
        $base = (new StoreTripRequest($this->all()))->rules();

        // الصور اختيارية في التعديل (لو اترفعت جديدة تستبدل القديمة)
        $base['images'] = ['sometimes', 'array', 'min:1', 'max:10'];

        return array_map(
            fn ($r) => array_map(fn ($rule) => is_string($rule) && str_starts_with($rule, 'required') ? str_replace('required', 'sometimes', $rule) : $rule, $r),
            $base
        );
    }
}
