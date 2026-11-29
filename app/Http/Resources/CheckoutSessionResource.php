<?php

namespace App\Http\Resources;

use App\Models\CheckoutSession;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin CheckoutSession
 */
class CheckoutSessionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'service' => $this->service,
            'status' => $this->status,
            'idempotency_key' => $this->idempotency_key,
            'quote' => $this->quote,
            'quoted_total_cents' => $this->quoted_total_cents,
            'revalidated_total_cents' => $this->revalidated_total_cents,
            'price_changed' => $this->priceChanged(),
            'price_changed_at' => $this->price_changed_at?->toISOString(),
            'price_change_accepted_at' => $this->price_change_accepted_at?->toISOString(),
            'revalidated_at' => $this->revalidated_at?->toISOString(),
            'booking_id' => $this->booking_id,
            'expires_at' => $this->expires_at?->toISOString(),
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
