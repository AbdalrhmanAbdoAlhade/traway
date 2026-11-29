<?php

namespace App\Http\Resources;

use App\Models\EsimPackage;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin EsimPackage
 */
class EsimPackageResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'country_code' => $this->country_code,
            'name' => $this->name,
            'data_mb' => $this->data_mb,
            'validity_days' => $this->validity_days,
            'sale_price_cents' => $this->sale_price_cents,
            'is_active' => $this->is_active,
            'synced_at' => $this->synced_at?->toISOString(),
        ];
    }
}
