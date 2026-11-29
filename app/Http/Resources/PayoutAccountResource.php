<?php

namespace App\Http\Resources;

use App\Models\PayoutAccount;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin PayoutAccount
 */
class PayoutAccountResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'organization_id' => $this->organization_id,
            'type' => $this->type,
            'label' => $this->label,
            'account_name' => $this->account_name,
            'account_number_masked' => $this->maskedAccountNumber(),
            'iban_masked' => $this->maskedIban(),
            'bank_name' => $this->bank_name,
            'swift_code' => $this->swift_code,
            'country_code' => $this->country_code,
            'currency' => Money::CURRENCY,
            'is_default' => $this->is_default,
            'status' => $this->status,
            'verified_at' => $this->verified_at?->toISOString(),
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
