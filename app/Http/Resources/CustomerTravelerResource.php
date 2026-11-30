<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class CustomerTravelerResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                    => $this->id,
            'full_name'             => $this->full_name,
            'name_ar'               => $this->name_ar,
            'name_en'               => $this->name_en,
            'display_name'          => $this->displayName(),
            'id_type'               => $this->id_type->value,
            'id_type_label'         => $this->id_type->label(),
            'id_number'             => $this->id_number,
            'nationality'           => $this->nationality,
            'gender'                => $this->gender?->value,
            'gender_label'          => $this->gender?->label(),
            'birth_date'            => $this->birth_date?->toIso8601String(),
            'relationship'          => $this->relationship?->value,
            'relationship_label'    => $this->relationship?->label(),
            'passport_number'       => $this->passport_number,
            'passport_issuer'       => $this->passport_issuer,
            'passport_issue_date'   => $this->passport_issue_date?->toIso8601String(),
            'passport_expiry_date'  => $this->passport_expiry_date?->toIso8601String(),
            'passport_expiring_soon' => $this->passportExpiringSoon(),
            'passport_expired'      => $this->passportExpired(),
            'phone'                 => $this->phone,
            'email'                 => $this->email,
            'photo_path'            => $this->photo_path,
            'photo_url'             => $this->photo_path ? Storage::disk('public')->url($this->photo_path) : null,
            'notes'                 => $this->notes,
            'is_primary'            => (bool) $this->is_primary,
            'created_at'            => $this->created_at?->toIso8601String(),
        ];
    }
}
