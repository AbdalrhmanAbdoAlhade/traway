<?php

namespace App\Http\Resources;

use App\Models\Coupon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Coupon */
class CouponResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'organization_id' => $this->organization_id,
            'code' => $this->code,
            'campaign_name' => $this->campaign_name,
            'service_scope' => $this->service_scope,
            'discount_type' => $this->discount_type,
            'discount_value' => $this->discount_value,
            'starts_at' => $this->starts_at?->toISOString(),
            'ends_at' => $this->ends_at?->toISOString(),
            'max_usage' => $this->max_usage,
            'usage_count' => $this->usage_count,
            'remaining_usage' => $this->max_usage === null ? null : max(0, $this->max_usage - $this->usage_count),
            'max_uses_per_customer' => $this->max_uses_per_customer,
            'is_active' => $this->is_active,
            'is_within_window' => $this->isWithinWindow(),
            'redemptions_count' => $this->whenCounted('redemptions'),
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
