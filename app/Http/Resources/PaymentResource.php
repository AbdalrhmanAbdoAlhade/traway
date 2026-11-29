<?php

namespace App\Http\Resources;

use App\Models\Payment;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Payment
 */
class PaymentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'reference' => $this->reference,
            'booking_id' => $this->booking_id,
            'provider' => $this->provider,
            'status' => $this->status,
            'amount_cents' => $this->amount_cents,
            'currency' => Money::CURRENCY,
            'card_brand' => $this->card_brand,
            'card_last4' => $this->card_last4,
            'authorized_at' => $this->authorized_at?->toISOString(),
            'captured_at' => $this->captured_at?->toISOString(),
            'failed_at' => $this->failed_at?->toISOString(),
            'failure_code' => $this->failure_code,
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
