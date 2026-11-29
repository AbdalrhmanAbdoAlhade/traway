<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return array_merge(parent::toArray($request), [
            'passport_expiry_warning' => $this->passport_expiry !== null
                && $this->passport_expiry->lt(now()->addMonthsNoOverflow(6)),
        ]);
    }
}
