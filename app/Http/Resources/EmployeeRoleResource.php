<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EmployeeRoleResource extends JsonResource
{
    use LocalizesResource;

    public function toArray(Request $request): array
    {
        return [
            'id'             => $this->id,
            'type'           => $this->type->value,
            'type_label'     => $this->type->label(),

            // للعادي: اسم باللغة الحالية (string)
            // للأدمن: array كامل {ar, en}
            'name'           => $this->localized('name'),

            // للأدمن بس: الاسم الثنائي كامل دايماً (للتوافق مع الفرونت القديم)
            'name_i18n'      => $this->whenAdmin($this->bilingualRaw('name')),

            'permissions'    => $this->permissions,
            'is_system'      => $this->is_system,
            'partner_id'     => $this->partner_id,
            'members_count'  => $this->whenCounted('users'),
            'employees'      => $this->whenLoaded(
                'users',
                fn () => $this->users->pluck('name')->values()
            ),
            'created_by'     => $this->created_by,
            'created_at'     => $this->created_at?->toIso8601String(),
        ];
    }
}