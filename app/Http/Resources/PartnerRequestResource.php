<?php

namespace App\Http\Resources;

use App\Services\Admin\AdminPartnerService;
use App\Support\MediaUrl;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PartnerRequestResource extends JsonResource
{
    use LocalizesResource;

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

            'cover_image' => MediaUrl::public($this->cover_image_path),

            'status' => $this->status->value,
            'rejection_reason' => $this->rejection_reason,
            'commission_rate' => $this->commission_rate,

            'partner_id' => $this->partner_id,
            'partner' => $this->whenLoaded('partner', fn () => $this->partner ? [
                'id' => $this->partner->id,
                'name' => $this->partner->name,
                'name_i18n' => $this->whenAdmin($this->partner->bilingualRaw('name')),
                'cover_image' => MediaUrl::public($this->partner->cover_image_path),
            ] : null),

            'documents' => $this->whenLoaded(
                'documents',
                fn () => $this->documents->map(fn ($d) => [
                    'id' => $d->id,
                    'type' => $d->type,
                    'type_label' => AdminPartnerService::documentLabel($d->type),
                    'original_name' => $d->original_name,
                    'file_url' => MediaUrl::public($d->file_path),
                    'created_at' => $d->created_at?->toIso8601String(),
                ])->values()
            ),

            'reviewed_at' => $this->reviewed_at,
            'created_at' => $this->created_at,
        ];
    }
}