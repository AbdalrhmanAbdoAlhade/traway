<?php

namespace App\Http\Resources\Admin;

use App\Support\MediaUrl;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class VisaCountryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $partner = $this->responsiblePartner;

        return [
            'id' => $this->id,
            'code' => $this->code,

            'name' => $this->name,
            'name_i18n' => $this->bilingualRaw('name'),

            'image' => $this->image_path
                ? MediaUrl::public($this->image_path)
                : null,

            'is_active' => $this->is_active,
            'types_count' => $this->whenCounted('types'),

            'responsible_partner' => $partner?->name,
            'responsible_partner_i18n' => $partner?->bilingualRaw('name'),
        ];
    }
}
