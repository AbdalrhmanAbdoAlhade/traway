<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RoleTemplateResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'family' => $this->family,
            'description' => $this->description,
            'permissions' => $this->relationLoaded('permissions')
                ? $this->permissions->pluck('name')->values()->all()
                : [],
            'is_system' => (bool) $this->is_system,
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
