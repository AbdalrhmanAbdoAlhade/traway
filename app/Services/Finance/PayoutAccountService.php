<?php

namespace App\Services\Finance;

use App\Exceptions\BusinessRuleException;
use App\Models\Organization;
use App\Models\PayoutAccount;
use App\Models\PayoutRequest;
use App\Models\User;
use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class PayoutAccountService
{
    public function query(Organization $organization): Builder
    {
        return PayoutAccount::query()->where('organization_id', $organization->getKey());
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(Organization $organization, array $data, User $actor): PayoutAccount
    {
        return DB::transaction(function () use ($organization, $data, $actor) {
            $isDefault = (bool) ($data['is_default'] ?? $this->query($organization)->count() === 0);

            if ($isDefault) {
                $this->clearDefault($organization);
            }

            $account = PayoutAccount::create([
                'organization_id' => $organization->getKey(),
                'type' => $data['type'] ?? PayoutAccount::TYPE_BANK,
                'label' => $data['label'] ?? null,
                'account_name' => $data['account_name'],
                'account_number' => $data['account_number'] ?? null,
                'iban' => $data['iban'] ?? null,
                'bank_name' => $data['bank_name'] ?? null,
                'swift_code' => $data['swift_code'] ?? null,
                'country_code' => isset($data['country_code']) ? strtoupper($data['country_code']) : null,
                'currency' => Money::CURRENCY,
                'is_default' => $isDefault,
                // A new account is never trusted until platform staff verify it.
                'status' => PayoutAccount::STATUS_PENDING,
                'created_by' => $actor->getKey(),
            ]);

            return $account;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(PayoutAccount $account, array $data, User $actor): PayoutAccount
    {
        return DB::transaction(function () use ($account, $data) {
            $organization = $account->organization;

            if (array_key_exists('is_default', $data) && $data['is_default']) {
                $this->clearDefault($organization);
            }

            $account->fill(array_intersect_key($data, array_flip([
                'type', 'label', 'account_name', 'account_number', 'iban', 'bank_name',
                'swift_code', 'country_code', 'is_default',
            ])));

            if (isset($data['country_code'])) {
                $account->country_code = strtoupper($data['country_code']);
            }

            $account->currency = Money::CURRENCY;

            // Any material change invalidates the previous verification.
            if ($account->isDirty(['account_number', 'iban', 'bank_name', 'swift_code', 'account_name'])) {
                $account->forceFill([
                    'status' => PayoutAccount::STATUS_PENDING,
                    'verified_by' => null,
                    'verified_at' => null,
                    'rejection_reason' => null,
                ]);
            }

            $account->save();

            return $account->refresh();
        });
    }

    public function makeDefault(PayoutAccount $account): PayoutAccount
    {
        if ($account->status !== PayoutAccount::STATUS_VERIFIED) {
            throw new BusinessRuleException('Only a verified account can be the default payout account.');
        }

        return DB::transaction(function () use ($account) {
            $this->clearDefault($account->organization);
            $account->forceFill(['is_default' => true])->save();

            return $account->refresh();
        });
    }

    public function delete(PayoutAccount $account): void
    {
        if ($account->payoutRequests()->whereIn('status', [
            PayoutRequest::STATUS_REQUESTED,
            PayoutRequest::STATUS_APPROVED,
            PayoutRequest::STATUS_PROCESSING,
        ])->exists()) {
            throw new BusinessRuleException('This account is used by an active payout request.');
        }

        $account->delete();
    }

    public function verify(PayoutAccount $account, User $actor, string $status, ?string $reason = null): PayoutAccount
    {
        if (! in_array($status, [PayoutAccount::STATUS_VERIFIED, PayoutAccount::STATUS_REJECTED], true)) {
            throw new BusinessRuleException('Unsupported verification status.');
        }

        if ($status === PayoutAccount::STATUS_REJECTED && ($reason === null || trim($reason) === '')) {
            throw new BusinessRuleException('A rejection reason is required.');
        }

        $account->forceFill([
            'status' => $status,
            'verified_by' => $actor->getKey(),
            'verified_at' => now(),
            'rejection_reason' => $status === PayoutAccount::STATUS_REJECTED ? $reason : null,
            'is_default' => $status === PayoutAccount::STATUS_VERIFIED ? $account->is_default : false,
        ])->save();

        return $account->refresh();
    }

    private function clearDefault(Organization $organization): void
    {
        PayoutAccount::query()
            ->where('organization_id', $organization->getKey())
            ->where('is_default', true)
            ->update(['is_default' => false, 'default_owner_key' => null]);
    }
}
