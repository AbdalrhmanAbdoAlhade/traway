<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\PartnerLedgerEntry
 */
class LedgerEntryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type,
            'amount_cents' => $this->amount_cents,
            'booking' => $this->whenLoaded('booking', fn () => $this->booking ? [
                'reference' => $this->booking->reference,
                'service' => $this->booking->service,
            ] : null),
            'description' => $this->description,
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}