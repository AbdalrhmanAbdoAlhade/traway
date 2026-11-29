<?php

namespace App\Http\Resources;

use App\Models\VisaOffering;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin VisaOffering
 */
class VisaOfferingResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'organization_id' => $this->organization_id,
            'country_code' => $this->country_code,
            'visa_type' => $this->visa_type,
            'name' => $this->name,
            'description' => $this->description,
            'price_cents' => $this->price_cents,
            'expected_days_min' => $this->expected_days_min,
            'expected_days_max' => $this->expected_days_max,
            'offered_from' => $this->offered_from?->toISOString(),
            'offered_until' => $this->offered_until?->toISOString(),
            'issued_validity_days' => $this->issued_validity_days,
            'is_active' => $this->is_active,
            'requirements' => $this->whenLoaded('documents', fn () => $this->documents->map(fn ($doc) => [
                'id' => $doc->id,
                'document_type' => $doc->document_type,
                'name' => $doc->name,
                'is_required' => (bool) $doc->is_mandatory,
                'is_mandatory' => (bool) $doc->is_mandatory,
                'sort_order' => (int) $doc->sort_order,
            ])->values()),
        ];
    }
}
