<?php

namespace App\Http\Resources;

use App\Models\PayoutRequest;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin PayoutRequest
 */
class PayoutRequestResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'reference' => $this->reference,
            'organization_id' => $this->organization_id,
            'organization' => $this->whenLoaded('organization', fn () => [
                'id' => $this->organization->id,
                'name' => $this->organization->name,
                'type' => $this->organization->type,
            ]),
            'payout_account' => $this->whenLoaded('payoutAccount', fn () => $this->payoutAccount ? [
                'id' => $this->payoutAccount->id,
                'label' => $this->payoutAccount->label,
                'type' => $this->payoutAccount->type,
                'bank_name' => $this->payoutAccount->bank_name,
                'currency' => Money::CURRENCY,
            ] : null),
            'amount_cents' => $this->amount_cents,
            'currency' => Money::CURRENCY,
            'status' => $this->status,
            'method' => $this->method,
            'requested_at' => $this->requested_at?->toISOString(),
            'approved_at' => $this->approved_at?->toISOString(),
            'processing_at' => $this->processing_at?->toISOString(),
            'transferred_at' => $this->transferred_at?->toISOString(),
            'rejected_at' => $this->rejected_at?->toISOString(),
            'cancelled_at' => $this->cancelled_at?->toISOString(),
            'rejection_reason' => $this->rejection_reason,
            'failure_reason' => $this->failure_reason,
            'bank_reference' => $this->bank_reference,
            'settlements' => $this->whenLoaded('items', fn () => $this->items->map(fn ($item) => [
                'settlement_period_id' => $item->settlement_period_id,
                'amount_cents' => $item->amount_cents,
                'active' => $item->isActive(),
            ])->values()),
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
