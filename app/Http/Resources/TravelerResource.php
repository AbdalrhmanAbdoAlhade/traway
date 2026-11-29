<?php

namespace App\Http\Resources;

use App\Models\Traveler;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Traveler
 */
class TravelerResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type,
            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            'full_name' => trim($this->first_name.' '.$this->last_name),
            'gender' => $this->gender,
            'date_of_birth' => $this->date_of_birth?->toDateString(),
            'nationality' => $this->nationality,
            'passport_issuing_country' => $this->passport_issuing_country,
            'passport_expires_at' => $this->passport_expires_at?->toDateString(),
            'passport_expiry_warning' => $this->passport_expires_at !== null
                && $this->passport_expires_at->lt(now()->addMonthsNoOverflow(6)),
            'has_passport' => $this->passport_number !== null && $this->passport_number !== '',
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
