<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrganizationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'legal_name' => $this->legal_name,
            'slug' => $this->slug,
            'type' => $this->type,
            'status' => $this->status,
            'country_code' => $this->country_code,
            'city' => $this->city,
            'phone' => $this->phone,
            'email' => $this->email,
            'commission_rate_bp' => $this->commission_rate_bp,
            'suspended_at' => $this->suspended_at?->toISOString(),
            'suspension_reason' => $this->suspension_reason,
            'logo_url' => $this->logo_url,
            'description' => $this->description,
            'settings' => $this->settings,
            'owner' => new UserResource($this->whenLoaded('owner')),
            'members_count' => $this->whenCounted('members'),
            'services' => $this->whenLoaded('serviceRecords', fn () => $this->serviceRecords->pluck('service')->values()),
            'visa_countries' => $this->whenLoaded('visaCountries', fn () => $this->visaCountries->map(fn ($country) => [
                'id' => $country->id,
                'code' => $country->code,
                'name' => $country->name_en ?? $country->name_ar,
            ])->values()),
            'my_role' => $this->when(
                isset($this->pivot) || method_exists($this, 'currentUserRole'),
                fn () => $this->currentUserRole?->only(['id', 'name', 'slug'])
            ),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
