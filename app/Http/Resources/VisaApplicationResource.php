<?php

namespace App\Http\Resources;

use App\Models\VisaApplication;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin VisaApplication
 */
class VisaApplicationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'status' => $this->status,
            'user' => $this->whenLoaded('user', fn () => [
                'id' => $this->user->id,
                'name' => $this->user->name,
                'email' => $this->user->email,
            ]),
            'booking' => $this->whenLoaded('booking', fn () => $this->booking ? [
                'id' => $this->booking->id,
                'reference' => $this->booking->reference,
                'status' => $this->booking->status,
            ] : null),
            'offering' => $this->whenLoaded('offering', fn () => $this->offering ? [
                'id' => $this->offering->id,
                'country_code' => $this->offering->country_code,
                'visa_type' => $this->offering->visa_type,
                'name' => $this->offering->name,
            ] : null),
            'visa_offering_id' => $this->visa_offering_id,
            'assigned_membership_id' => $this->assigned_membership_id,
            'applicant_name' => $this->applicant_name,
            'nationality' => $this->nationality,
            'price_cents' => $this->price_cents,
            'expected_days_min' => $this->expected_days_min,
            'expected_days_max' => $this->expected_days_max,
            'visa_valid_from' => $this->visa_valid_from?->toDateString(),
            'visa_valid_until' => $this->visa_valid_until?->toDateString(),
            'rejection_reason' => $this->rejection_reason,
            'decided_at' => $this->decided_at?->toISOString(),
            'submitted_at' => $this->submitted_at?->toISOString(),
            'documents' => $this->whenLoaded('documents', fn () => $this->documents->map(fn ($document) => [
                'id' => $document->id,
                'original_name' => $document->original_name,
                'mime_type' => $document->mime_type,
                'size_bytes' => $document->size_bytes,
                'status' => $document->status,
                'rejection_reason' => $document->rejection_reason,
                'reviewed_at' => $document->reviewed_at?->toISOString(),
            ])->values()),
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
