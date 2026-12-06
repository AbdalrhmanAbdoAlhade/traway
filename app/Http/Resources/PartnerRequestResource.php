<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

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

            'cover_image' => $this->cover_image_path
                ? Storage::disk('public')->url($this->cover_image_path)
                : null,

            'status' => $this->status->value,
            'rejection_reason' => $this->rejection_reason,
            'commission_rate' => $this->commission_rate,

            'partner' => $this->whenLoaded('partner', fn () => $this->partner ? [
                'id' => $this->partner->id,
                'name' => $this->partner->name,
                'cover_image' => $this->partner->cover_image_path
                    ? Storage::disk('public')->url($this->partner->cover_image_path)
                    : null,
            ] : null),

            'documents' => $this->whenLoaded(
                'documents',
                fn () => $this->documents->map(fn ($d) => [
                    'id' => $d->id,
                    'type' => $d->type,
                    'original_name' => $d->original_name,
                ])
            ),

            'reviewed_at' => $this->reviewed_at,
            'created_at' => $this->created_at,
        ];
    }
}
