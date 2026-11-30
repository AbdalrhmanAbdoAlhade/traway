<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EsimPackageResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'country' => $this->country,
            'package' => $this->data_amount,
            'validity' => $this->validityLabel(),
            'provider_cost' => (float) $this->provider_cost,
            'final_cost' => (float) $this->final_cost,
            'sell_price' => (float) $this->sell_price,
            'profit' => $this->profit(),
            'is_published' => $this->is_published,
            'coverage' => $this->coverage,
            'speed' => $this->speed,
            'refund_policy' => $this->refund_policy,
            'features' => $this->features,
            'activation' => $this->activation,
        ];
    }
}
