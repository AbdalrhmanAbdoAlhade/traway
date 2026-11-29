<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrganizationApplicationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type,
            'business_name' => $this->business_name,
            'responsible_name' => $this->responsible_name,
            'email' => $this->email,
            'phone' => $this->phone,
            'country_code' => $this->country_code,
            'city' => $this->city,
            'status' => $this->status,
            'organization_id' => $this->organization_id,
            'organization' => new OrganizationResource($this->whenLoaded('organization')),
            'reviewer' => new UserResource($this->whenLoaded('reviewer')),
            'reviewed_at' => $this->reviewed_at?->toISOString(),
            'rejection_reason' => $this->rejection_reason,
            'terms_accepted_at' => $this->terms_accepted_at?->toISOString(),
            'activation_expires_at' => $this->activation_expires_at?->toISOString(),
            'activation_used_at' => $this->activation_used_at?->toISOString(),
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
