<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EmployeeRoleResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type->value,
            'name' => $this->name,
            'is_system' => $this->is_system,
            'permissions' => $this->permissions,
            'members_count' => $this->whenCounted('users'),
            'created_at' => $this->created_at,
        ];
    }
}
