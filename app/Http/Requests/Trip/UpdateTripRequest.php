<?php

namespace App\Http\Requests\Trip;

use Illuminate\Foundation\Http\FormRequest;

class UpdateTripRequest extends FormRequest
{
    public function rules(): array
    {
        $base = (new StoreTripRequest($this->all()))->rules();

        foreach ($base as $attribute => $rules) {
            $isNested = str_contains($attribute, '.*.');

            $rules = array_filter(array_map(
                function ($rule) use ($attribute, $isNested) {
                    if (! is_string($rule)) {
                        return $rule;
                    }

                    // قواعد required_without خاصة بالإنشاء فقط
                    if (
                        in_array($attribute, [
                            'name',
                            'name_ar',
                            'destination',
                            'destination_ar',
                        ], true)
                        && (str_starts_with($rule, 'required_without:') || str_starts_with($rule, 'required_without_all:'))
                    ) {
                        return null;
                    }

                    // الحقول الأساسية تصبح اختيارية في التحديث
                    // مع الحفاظ على required للحقول داخل المصفوفات
                    if (! $isNested && $rule === 'required') {
                        return 'sometimes';
                    }

                    return $rule;
                },
                $rules
            ));

            $base[$attribute] = array_values($rules);
        }

        // الصور اختيارية في التعديل
        $base['images'] = ['sometimes', 'array', 'min:1', 'max:10'];

        return $base;
    }
}
