<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PartnerRequestResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'request_number' => $this->request_number,
            'type' => $this->type->value,
            'business_name' => $this->business_name,
            'city' => $this->city,
            'contact_name' => $this->contact_name,
            'phone' => $this->phone,
            'email' => $this->email,
            'status' => $this->status->value,
            'rejection_reason' => $this->rejection_reason,
          'commission_rate' => $this->whenLoaded(
          'partner',
          fn () => $this->partner
              ? (float) $this->partner->commission_rate
              : null
      ),
            'documents' => $this->whenLoaded('documents', fn () => $this->documents->map(fn ($d) => [
                'id' => $d->id,
                'type' => $d->type,
                'original_name' => $d->original_name,
            ])),
            'reviewed_at' => $this->reviewed_at,
            'created_at' => $this->created_at,
        ];
    }
}
