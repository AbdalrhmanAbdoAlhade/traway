<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    use LocalizesResource;

    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'role' => $this->role->value,
            'employee_type' => $this->employee_type?->value,
            'status' => $this->status->value,

            'position' => $this->whenLoaded('employeeRole', fn () => $this->employeeRole ? [
                'id' => $this->employeeRole->id,
                'name' => $this->employeeRole->name,
                'name_i18n' => $this->whenAdmin($this->employeeRole->bilingualRaw('name')),
            ] : null),

            'permissions' => $this->effectivePermissions(),

            'modules' => \App\Support\Permissions::modulesForUser($this->resource),

            'partner' => $this->whenLoaded('partner', fn () => $this->partner ? [
                'id' => $this->partner->id,
                'type' => $this->partner->type->value,
                'name' => $this->partner->name,
                'name_i18n' => $this->whenAdmin($this->partner->bilingualRaw('name')),
                'city' => $this->partner->city,
                'city_i18n' => $this->whenAdmin($this->partner->bilingualRaw('city')),
            ] : null),

            'last_login_at' => $this->last_login_at,
        ];
    }
}