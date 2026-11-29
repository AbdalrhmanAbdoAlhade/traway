<?php

namespace App\Http\Resources;

use App\Models\Refund;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Refund
 */
class RefundResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'reference' => $this->reference,
            'booking_id' => $this->booking_id,
            'payment_id' => $this->payment_id,
            'type' => $this->type,
            'status' => $this->status,
            'amount_cents' => $this->amount_cents,
            'reason' => $this->reason,
            'requested_at' => $this->requested_at?->toISOString(),
            'approved_at' => $this->approved_at?->toISOString(),
            'processed_at' => $this->processed_at?->toISOString(),
            'succeeded_at' => $this->succeeded_at?->toISOString(),
            'failed_at' => $this->failed_at?->toISOString(),
            'rejection_reason' => $this->rejection_reason,
            'failure_reason' => $this->failure_reason,
            'manual_reference' => $this->manual_reference,
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
