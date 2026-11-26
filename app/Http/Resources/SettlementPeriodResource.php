<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\SettlementPeriod
 */
class SettlementPeriodResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $isAdmin = (bool) $request->attributes->get('is_admin', false);

        return [
            'id' => $this->id,
            'organization' => $this->whenLoaded('organization', fn () => [
                'id' => $this->organization->id,
                'name' => $this->organization->name,
                'type' => $this->organization->type,
            ]),
            'organization_id' => $this->organization_id,
            'period_start' => $this->period_start?->toDateString(),
            'period_end' => $this->period_end?->toDateString(),
            'period_last_day' => $this->period_end?->subDay()->toDateString(),
            'status' => $this->status,
            'sales_cents' => $this->sales_cents,
            'commission_cents' => $this->commission_cents,
            'refunds_cents' => $this->refunds_cents,
            'gateway_fees_cents' => $this->gateway_fees_cents,
            'chargebacks_cents' => $this->chargebacks_cents,
            'adjustments_cents' => $this->adjustments_cents,
            'net_cents' => $this->net_cents,
            'carried_in_cents' => $this->carried_in_cents,
            'carried_out_cents' => $this->carried_out_cents,
            'due_cents' => $this->due_cents,
            'currency' => 'USD',
            'items_count' => $this->items_count,
            'payout' => $this->whenLoaded('payoutRequest', fn () => $this->payoutRequest ? [
                'reference' => $this->payoutRequest->reference,
                'status' => $this->payoutRequest->status,
                'transferred_at' => $this->payoutRequest->transferred_at?->toISOString(),
            ] : null),
            'computed_at' => $this->computed_at?->toISOString(),
            'submitted_at' => $this->submitted_at?->toISOString(),
            'transferred_at' => $this->transferred_at?->toISOString(),
            'failure_reason' => $isAdmin ? $this->failure_reason : null,
        ];
    }
}