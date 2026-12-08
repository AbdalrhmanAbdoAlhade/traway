<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EmployeeRoleResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'             => $this->id,
            'type'           => $this->type->value,
            'type_label'     => $this->type->label(),
            'name'           => $this->name,                 // اسم حسب اللغة الحالية
            'name_i18n'      => $this->localizedName,        // الاسم ثنائي اللغة
            'permissions'    => $this->permissions,
            'is_system'      => $this->is_system,
            'partner_id'     => $this->partner_id,
            'members_count'  => $this->whenCounted('users'),
            'created_by'     => $this->created_by,
            'created_at'     => $this->created_at?->toIso8601String(),
        ];
    }
}
