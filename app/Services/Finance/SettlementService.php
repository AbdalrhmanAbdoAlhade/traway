<?php

namespace App\Services\Finance;

use App\Events\Finance\SettlementTransferred;
use App\Exceptions\BusinessRuleException;
use App\Models\Organization;
use App\Models\OrganizationDocument;
use App\Models\PartnerLedgerEntry;
use App\Models\PayoutAccount;
use App\Models\PayoutItem;
use App\Models\PayoutRequest;
use App\Models\SettlementItem;
use App\Models\SettlementPeriod;
use App\Models\User;
use App\Services\Support\NotificationService;
use Carbon\CarbonImmutable;
use Generator;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * 15-day settlement cycle over the append-only partner ledger.
 *
 * Layers stay separate: the ledger holds immutable facts, the partner balance is
 * SUM(ledger) and is never stored, a settlement period is a closed claim over a
 * set of entries, and a payout request is the transfer of money already due.
 * A transferred period is never reopened; corrections post new ledger entries
 * that the next period claims.
 *
 * Payout lifecycle (maker-checker):
 *
 *   requested -> approved -> processing -> transferred
 *        |            |            |
 *        v            v            v
 *    cancelled    rejected       failed
 *
 * A settlement period is reserved by exactly one active payout. Rejection,
 * cancellation and failure release the reservation so the period can be paid
 * again; nothing is ever double-allocated.
 */
class SettlementService
{
    public function __construct(
        private readonly NotificationService $notifications) {}

    /*
    |--------------------------------------------------------------------------
    | Windows
    |--------------------------------------------------------------------------
    */

    /**
     * The fixed-length window (in the settlement timezone) that contains a moment.
     *
     * @return array{start: CarbonImmutable, end: CarbonImmutable}
     */
    public function windowFor(CarbonImmutable $moment): array
    {
        $tz = $this->timezone();
        $cycle = $this->cycleDays();

        $localDate = $moment->setTimezone($tz)->toDateString();
        $anchorDate = (string) config('traway.settlement.anchor_date', '2026-11-01');

        $days = (int) round(
            CarbonImmutable::parse($anchorDate, 'UTC')->diffInDays(CarbonImmutable::parse($localDate, 'UTC'), false)
        );

        $offset = (int) floor($days / $cycle) * $cycle;

        $startDate = CarbonImmutable::parse($anchorDate, 'UTC')->addDays($offset)->toDateString();
        $endDate = CarbonImmutable::parse($startDate, 'UTC')->addDays($cycle)->toDateString();

        return [
            'start' => CarbonImmutable::parse($startDate, $tz)->startOfDay(),
            'end' => CarbonImmutable::parse($endDate, $tz)->startOfDay(),
        ];
    }

    /**
     * The most recent window that has fully ended.
     *
     * @return array{start: CarbonImmutable, end: CarbonImmutable}
     */
    public function lastCompletedWindow(?CarbonImmutable $now = null): array
    {
        $current = $this->windowFor($now ?? CarbonImmutable::now());

        return $this->windowFor($current['start']->subDay());
    }

    /*
    |--------------------------------------------------------------------------
    | Compute / recompute
    |--------------------------------------------------------------------------
    */

    /**
     * Settles the window that contains $date for one partner. Safe to repeat:
     * a pending/failed period is recomputed, a processing/transferred one is
     * returned untouched.
     */
    public function computeForDate(Organization $organization, CarbonImmutable $date, ?User $actor = null): SettlementPeriod
    {
        $window = $this->windowFor($date);

        if ($window['end']->gt(CarbonImmutable::now())) {
            throw new BusinessRuleException(
                'This window has not ended yet. It closes on '.$window['end']->toDateString().'.'
            );
        }

        return $this->computeWindow($organization, $window);
    }

    public function recompute(SettlementPeriod $period): SettlementPeriod
    {
        return DB::transaction(function () use ($period) {
            Organization::query()->whereKey($period->organization_id)->lockForUpdate()->firstOrFail();

            $locked = SettlementPeriod::query()->lockForUpdate()->findOrFail($period->getKey());

            if (! $locked->isOpen()) {
                throw new BusinessRuleException('Only a pending or failed settlement can be recomputed.');
            }

            $this->assertNoActiveReservation($locked);

            // The carry-forward chain makes an older period immutable once a newer one exists.
            $hasLater = SettlementPeriod::query()
                ->where('organization_id', $locked->organization_id)
                ->where('period_start', '>=', CarbonImmutable::parse($locked->period_end)->toDateString())
                ->exists();

            if ($hasLater) {
                throw new BusinessRuleException('A later settlement exists, so this one can no longer be recomputed.');
            }

            return $this->relink($locked, true);
        });
    }

    /**
     * Creates the periods for the last completed window of every partner that
     * has something to settle. Idempotent; used by the scheduled command.
     *
     * @return array{created:int, skipped:int}
     */
    public function closeDueWindows(?CarbonImmutable $now = null): array
    {
        $window = $this->lastCompletedWindow($now);
        $created = 0;
        $skipped = 0;

        Organization::query()
            ->where('type', '!=', Organization::TYPE_PLATFORM)
            ->chunkById(100, function ($organizations) use ($window, &$created, &$skipped) {
                foreach ($organizations as $organization) {
                    $this->closeWindowFor($organization, $window) ? $created++ : $skipped++;
                }
            });

        return ['created' => $created, 'skipped' => $skipped];
    }

    /**
     * @param  array{start: CarbonImmutable, end: CarbonImmutable}  $window
     */
    public function closeWindowFor(Organization $organization, array $window): bool
    {
        $start = $window['start']->toDateString();
        $end = $window['end']->toDateString();

        $exists = SettlementPeriod::query()
            ->where('organization_id', $organization->getKey())
            ->where('period_start', $start)
            ->where('period_end', $end)
            ->exists();

        if ($exists) {
            return false;
        }

        $carried = (int) SettlementPeriod::query()
            ->where('organization_id', $organization->getKey())
            ->where('period_end', $start)
            ->value('carried_out_cents');

        if (! $this->eligibleEntries($organization->getKey(), $window)->exists() && $carried >= 0) {
            return false;
        }

        try {
            $this->computeWindow($organization, $window);
        } catch (BusinessRuleException) {
            return false;
        }

        return true;
    }

    /*
    |--------------------------------------------------------------------------
    | Payout lifecycle
    |--------------------------------------------------------------------------
    */

    /**
     * Reserve one settlement period and open a payout request. The request is
     * NOT approved: a second operator must approve it.
     */
    public function submit(SettlementPeriod $period, User $actor): SettlementPeriod
    {
        return DB::transaction(function () use ($period, $actor) {
            $locked = SettlementPeriod::query()->lockForUpdate()->findOrFail($period->getKey());

            if (! $locked->isOpen()) {
                throw new BusinessRuleException('Only a pending or failed settlement can be submitted for payout.');
            }

            if ((int) $locked->due_cents < 1) {
                throw new BusinessRuleException('There is nothing to transfer for this settlement.');
            }

            $this->assertNoActiveReservation($locked);

            $organization = Organization::query()->lockForUpdate()->findOrFail($locked->organization_id);
            $account = $this->assertPayoutEligible($organization);

            $payout = $this->openPayout($organization, $account, $actor, [
                ['period' => $locked, 'amount_cents' => (int) $locked->due_cents],
            ]);

            $locked->forceFill([
                'status' => SettlementPeriod::STATUS_RESERVED,
                'payout_request_id' => $payout->getKey(),
                'submitted_at' => now(),
                'failure_reason' => null,
            ])->save();

            $locked->statusHistories()->create([
                'from_status' => null,
                'to_status' => SettlementPeriod::STATUS_RESERVED,
                'actor_user_id' => $actor->getKey(),
                'note' => 'Reserved by payout '.$payout->reference,
            ]);

            return $locked->refresh()->load('payoutRequest');
        });
    }

    /**
     * Partner-initiated on-demand payout across several available periods.
     *
     * @param  array<int, int>  $settlementIds
     */
    public function requestPayout(Organization $organization, User $actor, array $settlementIds): PayoutRequest
    {
        return DB::transaction(function () use ($organization, $actor, $settlementIds) {
            $organization = Organization::query()->lockForUpdate()->findOrFail($organization->getKey());
            $account = $this->assertPayoutEligible($organization);

            $ids = array_values(array_unique(array_map('intval', $settlementIds)));

            if ($ids === []) {
                throw new BusinessRuleException('Select at least one settlement period to pay out.');
            }

            $periods = SettlementPeriod::query()
                ->where('organization_id', $organization->getKey())
                ->whereIn('id', $ids)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($periods->count() !== count($ids)) {
                throw new BusinessRuleException('One of the selected settlements does not belong to this organization.');
            }

            $items = [];

            foreach ($periods as $period) {
                if (! $period->isAvailableForPayout()) {
                    throw new BusinessRuleException('Settlement '.$period->id.' is not available for payout.');
                }

                $items[] = ['period' => $period, 'amount_cents' => (int) $period->due_cents];
            }

            $payout = $this->openPayout($organization, $account, $actor, $items);

            foreach ($periods as $period) {
                $period->forceFill([
                    'status' => SettlementPeriod::STATUS_RESERVED,
                    'payout_request_id' => $payout->getKey(),
                    'submitted_at' => now(),
                    'failure_reason' => null,
                ])->save();

                $period->statusHistories()->create([
                    'from_status' => null,
                    'to_status' => SettlementPeriod::STATUS_RESERVED,
                    'actor_user_id' => $actor->getKey(),
                    'note' => 'Reserved by payout '.$payout->reference,
                ]);
            }

            $this->notifications->sendToPlatformStaff(
                'payout_ready',
                'Payout requested',
                $organization->name.' requested a payout of '.$this->money((int) $payout->amount_cents).'.',
                [
                    'payout_id' => $payout->getKey(),
                    'reference' => $payout->reference,
                    'target' => ['screen' => 'AdminFinance', 'id' => $payout->getKey()],
                ],
            );

            return $payout->load('items');
        });
    }

    public function approvePayout(PayoutRequest $payout, User $approver): PayoutRequest
    {
        return DB::transaction(function () use ($payout, $approver) {
            $locked = PayoutRequest::query()->lockForUpdate()->findOrFail($payout->getKey());

            if ($locked->status !== PayoutRequest::STATUS_REQUESTED) {
                throw new BusinessRuleException('Only a requested payout can be approved.');
            }

            if ($locked->requested_by !== null && (int) $locked->requested_by === (int) $approver->getKey()) {
                throw new BusinessRuleException('The requester cannot approve their own payout.');
            }

            // BR-101: eligibility is re-checked at approval, not only at request.
            $this->assertPayoutEligible(
                Organization::query()->findOrFail($locked->organization_id)
            );

            $from = $locked->status;
            $locked->forceFill([
                'status' => PayoutRequest::STATUS_APPROVED,
                'approved_by' => $approver->getKey(),
                'approved_at' => now(),
            ])->save();

            $locked->statusHistories()->create([
                'from_status' => $from,
                'to_status' => PayoutRequest::STATUS_APPROVED,
                'actor_user_id' => $approver->getKey(),
            ]);

            return $locked->refresh();
        });
    }

    public function rejectPayout(PayoutRequest $payout, User $actor, string $reason): PayoutRequest
    {
        return DB::transaction(function () use ($payout, $actor, $reason) {
            $locked = PayoutRequest::query()->lockForUpdate()->findOrFail($payout->getKey());

            if (! in_array($locked->status, [PayoutRequest::STATUS_REQUESTED, PayoutRequest::STATUS_APPROVED], true)) {
                throw new BusinessRuleException('Only a payout that has not started processing can be rejected.');
            }

            $from = $locked->status;
            $locked->forceFill([
                'status' => PayoutRequest::STATUS_REJECTED,
                'rejected_by' => $actor->getKey(),
                'rejected_at' => now(),
                'rejection_reason' => $reason,
            ])->save();

            $locked->statusHistories()->create([
                'from_status' => $from,
                'to_status' => PayoutRequest::STATUS_REJECTED,
                'actor_user_id' => $actor->getKey(),
                'note' => $reason,
            ]);

            $this->releaseReservations($locked, 'pending', $reason);

            return $locked->refresh();
        });
    }

    /**
     * The transfer has started (gateway call or manual bank instruction).
     */
    public function startPayoutProcessing(PayoutRequest $payout, User $actor, ?string $providerPayoutId = null): PayoutRequest
    {
        return DB::transaction(function () use ($payout, $actor, $providerPayoutId) {
            $locked = PayoutRequest::query()->lockForUpdate()->findOrFail($payout->getKey());

            if ($locked->status !== PayoutRequest::STATUS_APPROVED) {
                throw new BusinessRuleException('Only an approved payout can start processing.');
            }

            // BR-101: documents/account must still be valid when money is sent.
            $this->assertPayoutEligible(
                Organization::query()->findOrFail($locked->organization_id)
            );

            $from = $locked->status;
            $locked->forceFill([
                'status' => PayoutRequest::STATUS_PROCESSING,
                'processed_by' => $actor->getKey(),
                'processing_at' => now(),
                'provider_payout_id' => $providerPayoutId,
            ])->save();

            $locked->statusHistories()->create([
                'from_status' => $from,
                'to_status' => PayoutRequest::STATUS_PROCESSING,
                'actor_user_id' => $actor->getKey(),
            ]);

            $this->eachReservedPeriod($locked, function (SettlementPeriod $period) use ($actor) {
                $from = $period->status;
                $period->forceFill(['status' => SettlementPeriod::STATUS_PROCESSING])->save();
                $period->statusHistories()->create([
                    'from_status' => $from,
                    'to_status' => SettlementPeriod::STATUS_PROCESSING,
                    'actor_user_id' => $actor->getKey(),
                ]);
            });

            return $locked->refresh();
        });
    }

    /**
     * The only closure of a payout (BR-099). Requires evidence that the money
     * actually left; posts the negative ledger entry so SUM(ledger) reflects it.
     */
    public function markPayoutTransferred(
        PayoutRequest $payout,
        User $actor,
        ?string $bankReference = null,
        ?string $receiptPath = null,
    ): PayoutRequest {
        return DB::transaction(function () use ($payout, $actor, $bankReference, $receiptPath) {
            $locked = PayoutRequest::query()->lockForUpdate()->findOrFail($payout->getKey());

            if ($locked->status !== PayoutRequest::STATUS_PROCESSING) {
                throw new BusinessRuleException('Only a payout in processing can be marked as transferred.');
            }

            if ($bankReference === null && $receiptPath === null && $locked->provider_payout_id === null) {
                throw new BusinessRuleException('A bank reference, receipt or provider payout id is required to confirm a transfer.');
            }

            $from = $locked->status;
            $locked->forceFill([
                'status' => PayoutRequest::STATUS_TRANSFERRED,
                'confirmed_by' => $actor->getKey(),
                'confirmed_at' => now(),
                'transferred_at' => now(),
                'bank_reference' => $bankReference ?? $locked->bank_reference,
                'receipt_path' => $receiptPath ?? $locked->receipt_path,
            ])->save();

            $locked->statusHistories()->create([
                'from_status' => $from,
                'to_status' => PayoutRequest::STATUS_TRANSFERRED,
                'actor_user_id' => $actor->getKey(),
                'note' => $bankReference,
            ]);

            PartnerLedgerEntry::create([
                'organization_id' => $locked->organization_id,
                'entry_key' => 'payout:'.$locked->getKey(),
                'type' => PartnerLedgerEntry::TYPE_PAYOUT,
                'amount_cents' => -1 * (int) $locked->amount_cents,
                'payout_request_id' => $locked->getKey(),
                'description' => 'Payout '.$locked->reference,
                'created_by' => $actor->getKey(),
            ]);

            $this->eachReservedPeriod($locked, function (SettlementPeriod $period) use ($actor) {
                $from = $period->status;
                $period->forceFill([
                    'status' => SettlementPeriod::STATUS_TRANSFERRED,
                    'transferred_at' => now(),
                ])->save();
                $period->statusHistories()->create([
                    'from_status' => $from,
                    'to_status' => SettlementPeriod::STATUS_TRANSFERRED,
                    'actor_user_id' => $actor->getKey(),
                ]);
            });

            DB::afterCommit(fn () => event(new SettlementTransferred($locked)));

            return $locked->refresh();
        });
    }

    public function markPayoutFailed(PayoutRequest $payout, User $actor, string $reason): PayoutRequest
    {
        return DB::transaction(function () use ($payout, $actor, $reason) {
            $locked = PayoutRequest::query()->lockForUpdate()->findOrFail($payout->getKey());

            if ($locked->status !== PayoutRequest::STATUS_PROCESSING) {
                throw new BusinessRuleException('Only a payout in processing can be marked as failed.');
            }

            $from = $locked->status;
            $locked->forceFill([
                'status' => PayoutRequest::STATUS_FAILED,
                'processed_by' => $actor->getKey(),
                'failure_reason' => $reason,
            ])->save();

            $locked->statusHistories()->create([
                'from_status' => $from,
                'to_status' => PayoutRequest::STATUS_FAILED,
                'actor_user_id' => $actor->getKey(),
                'note' => $reason,
            ]);

            $this->releaseReservations($locked, 'failed', $reason);

            return $locked->refresh();
        });
    }

    public function cancelPayout(PayoutRequest $payout, User $actor, string $reason): PayoutRequest
    {
        return DB::transaction(function () use ($payout, $actor, $reason) {
            $locked = PayoutRequest::query()->lockForUpdate()->findOrFail($payout->getKey());

            if (! in_array($locked->status, [PayoutRequest::STATUS_REQUESTED, PayoutRequest::STATUS_APPROVED], true)) {
                throw new BusinessRuleException('Only a payout that has not started processing can be cancelled.');
            }

            $from = $locked->status;
            $locked->forceFill([
                'status' => PayoutRequest::STATUS_CANCELLED,
                'cancelled_at' => now(),
                'cancellation_reason' => $reason,
            ])->save();

            $locked->statusHistories()->create([
                'from_status' => $from,
                'to_status' => PayoutRequest::STATUS_CANCELLED,
                'actor_user_id' => $actor->getKey(),
                'note' => $reason,
            ]);

            $this->releaseReservations($locked, 'pending', $reason);

            return $locked->refresh();
        });
    }

    /**
     * Convenience wrappers used by settlement-oriented screens.
     */
    public function markTransferred(SettlementPeriod $period, User $actor, ?string $providerPayoutId = null): SettlementPeriod
    {
        $period = SettlementPeriod::query()->findOrFail($period->getKey());

        if ($period->payout_request_id === null) {
            throw new BusinessRuleException('This settlement has no payout request.');
        }

        $payout = PayoutRequest::query()->findOrFail($period->payout_request_id);

        // The provider id is transfer evidence, not a receipt path.
        if ($providerPayoutId !== null) {
            $payout->forceFill(['provider_payout_id' => $providerPayoutId])->save();
        }

        $this->markPayoutTransferred($payout, $actor);

        return $period->refresh();
    }

    public function markFailed(SettlementPeriod $period, User $actor, string $reason): SettlementPeriod
    {
        $period = SettlementPeriod::query()->findOrFail($period->getKey());

        if ($period->payout_request_id === null) {
            throw new BusinessRuleException('This settlement has no payout request.');
        }

        $this->markPayoutFailed(PayoutRequest::query()->findOrFail($period->payout_request_id), $actor, $reason);

        return $period->refresh();
    }

    /*
    |--------------------------------------------------------------------------
    | Reads (one aggregation path for the partner view, the admin view and exports: BR-103)
    |--------------------------------------------------------------------------
    */

    /**
     * @param  array{status?:string,from?:string,to?:string,organization_id?:int}  $filters
     */
    public function partnerQuery(Organization $organization, array $filters = []): Builder
    {
        $query = SettlementPeriod::query()
            ->forOrganization($organization)
            ->with('payoutRequest:id,reference,status,transferred_at');

        return $this->applyFilters($query, $filters);
    }

    /**
     * @param  array{status?:string,from?:string,to?:string,organization_id?:int}  $filters
     */
    public function adminQuery(array $filters = []): Builder
    {
        $query = SettlementPeriod::query()
            ->with(['organization:id,name,type', 'payoutRequest:id,reference,status,transferred_at']);

        if (! empty($filters['organization_id'])) {
            $query->where('organization_id', (int) $filters['organization_id']);
        }

        return $this->applyFilters($query, $filters);
    }

    /**
     * @param  array{status?:string,from?:string,to?:string,organization_id?:int}  $filters
     */
    public function payoutQuery(array $filters = []): Builder
    {
        $query = PayoutRequest::query()
            ->with(['organization:id,name,type', 'payoutAccount', 'items']);

        if (! empty($filters['organization_id'])) {
            $query->where('organization_id', (int) $filters['organization_id']);
        }

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        return $query;
    }

    public function paginate(Builder $query, int $perPage = 20): LengthAwarePaginator
    {
        return $query->orderByDesc('period_start')->orderByDesc('id')->paginate(min(max($perPage, 1), 100));
    }

    /**
     * KPIs for the admin finance screen, from the same filtered query as the list.
     *
     * @return array<string, int>
     */
    public function adminKpis(Builder $query): array
    {
        $row = $query->toBase()
            ->reorder()
            ->selectRaw(
                'COALESCE(SUM(sales_cents), 0) as sales, '
                .'COALESCE(SUM(commission_cents), 0) as commission, '
                ."COALESCE(SUM(CASE WHEN status = 'pending' THEN due_cents ELSE 0 END), 0) as pending_due, "
                ."COALESCE(SUM(CASE WHEN status IN ('reserved','processing') THEN due_cents ELSE 0 END), 0) as processing_due, "
                ."COALESCE(SUM(CASE WHEN status = 'failed' THEN due_cents ELSE 0 END), 0) as failed_due, "
                ."COALESCE(SUM(CASE WHEN status = 'transferred' THEN due_cents ELSE 0 END), 0) as transferred"
            )
            ->first();

        return [
            'sales_cents' => (int) $row->sales,
            'commission_cents' => abs((int) $row->commission),
            'pending_due_cents' => (int) $row->pending_due,
            'processing_due_cents' => (int) $row->processing_due,
            'failed_due_cents' => (int) $row->failed_due,
            'transferred_cents' => (int) $row->transferred,
        ];
    }

    /**
     * Partner-facing numbers for the "upcoming settlements" panel.
     *
     * @return array<string, mixed>
     */
    public function summary(Organization $organization): array
    {
        $orgId = $organization->getKey();
        $window = $this->windowFor(CarbonImmutable::now());

        $balance = (int) PartnerLedgerEntry::query()->where('organization_id', $orgId)->sum('amount_cents');

        $unsettled = (int) DB::table('partner_ledger_entries as e')
            ->where('e.organization_id', $orgId)
            ->where('e.type', '<>', PartnerLedgerEntry::TYPE_PAYOUT)
            ->whereNotExists(function (QueryBuilder $q) {
                $q->selectRaw('1')->from('settlement_items as si')->whereColumn('si.partner_ledger_entry_id', 'e.id');
            })
            ->sum('e.amount_cents');

        $awaiting = (int) SettlementPeriod::query()
            ->forOrganization($organization)
            ->whereIn('status', [
                SettlementPeriod::STATUS_PENDING,
                SettlementPeriod::STATUS_RESERVED,
                SettlementPeriod::STATUS_PROCESSING,
                SettlementPeriod::STATUS_FAILED,
            ])->sum('due_cents');

        $last = SettlementPeriod::query()
            ->forOrganization($organization)
            ->where('status', SettlementPeriod::STATUS_TRANSFERRED)
            ->where('due_cents', '>', 0)
            ->orderByDesc('transferred_at')
            ->first();

        return [
            'ledger_balance_cents' => $balance,
            'unsettled_cents' => $unsettled,
            'awaiting_transfer_cents' => $awaiting,
            'current_window' => [
                'start' => $window['start']->toDateString(),
                'end' => $window['end']->toDateString(),
            ],
            'next_settlement_date' => $window['end']->toDateString(),
            'last_transfer' => $last ? [
                'settlement_id' => $last->id,
                'amount_cents' => $last->due_cents,
                'transferred_at' => $last->transferred_at?->toISOString(),
            ] : null,
        ];
    }

    /**
     * The ledger entries a period claimed.
     */
    public function entries(SettlementPeriod $period, int $perPage = 50): LengthAwarePaginator
    {
        return PartnerLedgerEntry::query()
            ->with('booking:id,reference,service')
            ->whereIn('id', function (QueryBuilder $q) use ($period) {
                $q->select('partner_ledger_entry_id')
                    ->from('settlement_items')
                    ->where('settlement_period_id', $period->getKey());
            })
            ->orderBy('id')
            ->paginate(min(max($perPage, 1), 200));
    }

    /**
     * @return array<int, string>
     */
    public function exportColumns(bool $withOrganization): array
    {
        $columns = [
            'settlement_id', 'period_start', 'period_end', 'status', 'sales', 'commission', 'refunds',
            'gateway_fees', 'chargebacks', 'adjustments', 'net', 'carried_in', 'carried_out', 'due',
            'currency', 'payout_reference', 'transferred_at',
        ];

        return $withOrganization ? array_merge(['organization_id', 'organization'], $columns) : $columns;
    }

    /**
     * @return Generator<int, array<string, mixed>>
     */
    public function exportRows(Builder $query, bool $withOrganization): Generator
    {
        foreach ($query->orderByDesc('period_start')->lazyById(500) as $period) {
            $row = [
                'settlement_id' => $period->id,
                'period_start' => $period->period_start->toDateString(),
                'period_end' => $period->period_end->toDateString(),
                'status' => $period->status,
                'sales' => $this->money($period->sales_cents),
                'commission' => $this->money($period->commission_cents),
                'refunds' => $this->money($period->refunds_cents),
                'gateway_fees' => $this->money($period->gateway_fees_cents),
                'chargebacks' => $this->money($period->chargebacks_cents),
                'adjustments' => $this->money($period->adjustments_cents),
                'net' => $this->money($period->net_cents),
                'carried_in' => $this->money($period->carried_in_cents),
                'carried_out' => $this->money($period->carried_out_cents),
                'due' => $this->money($period->due_cents),
                'currency' => 'USD',
                'payout_reference' => $period->payoutRequest?->reference,
                'transferred_at' => $period->transferred_at?->toDateTimeString(),
            ];

            if ($withOrganization) {
                $row = ['organization_id' => $period->organization_id, 'organization' => $period->organization?->name] + $row;
            }

            yield $row;
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Internals
    |--------------------------------------------------------------------------
    */

    /**
     * @param  array{start: CarbonImmutable, end: CarbonImmutable}  $window
     */
    private function computeWindow(Organization $organization, array $window): SettlementPeriod
    {
        if ($organization->type === Organization::TYPE_PLATFORM) {
            throw new BusinessRuleException('The platform organization has no settlements.');
        }

        $start = $window['start']->toDateString();
        $end = $window['end']->toDateString();

        return DB::transaction(function () use ($organization, $start, $end) {
            // Serializes concurrent computes for one partner.
            Organization::query()->whereKey($organization->getKey())->lockForUpdate()->firstOrFail();

            $period = SettlementPeriod::query()
                ->where('organization_id', $organization->getKey())
                ->where('period_start', $start)
                ->where('period_end', $end)
                ->lockForUpdate()
                ->first();

            if ($period !== null) {
                return $period->isOpen() ? $this->relink($period, true) : $period;
            }

            $later = SettlementPeriod::query()
                ->where('organization_id', $organization->getKey())
                ->where('period_start', '>=', $end)
                ->exists();

            if ($later) {
                throw new BusinessRuleException('A later settlement already exists; windows must be settled in order.');
            }

            $overlap = SettlementPeriod::query()
                ->where('organization_id', $organization->getKey())
                ->where('period_start', '<', $end)
                ->where('period_end', '>', $start)
                ->exists();

            if ($overlap) {
                throw new BusinessRuleException('This window overlaps an existing settlement.');
            }

            $period = SettlementPeriod::create([
                'organization_id' => $organization->getKey(),
                'period_start' => $start,
                'period_end' => $end,
                'status' => SettlementPeriod::STATUS_PENDING,
            ]);

            return $this->relink($period, false);
        });
    }

    /**
     * Claims every eligible, unclaimed ledger entry of the window and recomputes totals.
     * Must run inside a transaction holding the organization lock.
     */
    private function relink(SettlementPeriod $period, bool $recompute): SettlementPeriod
    {
        $start = CarbonImmutable::parse($period->period_start)->toDateString();
        $end = CarbonImmutable::parse($period->period_end)->toDateString();

        $window = [
            'start' => CarbonImmutable::parse($start, $this->timezone())->startOfDay(),
            'end' => CarbonImmutable::parse($end, $this->timezone())->startOfDay(),
        ];

        [$from, $to] = $this->utcBounds($window);

        if ($recompute) {
            SettlementItem::query()->where('settlement_period_id', $period->getKey())->delete();
        }

        $now = now()->toDateTimeString();

        DB::insert(
            'INSERT INTO settlement_items (settlement_period_id, partner_ledger_entry_id, amount_cents, created_at, updated_at) '
            .'SELECT ?, e.id, e.amount_cents, ?, ? FROM partner_ledger_entries e '
            .'WHERE e.organization_id = ? AND e.type <> ? AND e.created_at >= ? AND e.created_at < ? '
            .'AND NOT EXISTS (SELECT 1 FROM settlement_items si WHERE si.partner_ledger_entry_id = e.id)',
            [$period->getKey(), $now, $now, $period->organization_id, PartnerLedgerEntry::TYPE_PAYOUT, $from, $to]
        );

        $rows = DB::table('settlement_items as si')
            ->join('partner_ledger_entries as e', 'e.id', '=', 'si.partner_ledger_entry_id')
            ->where('si.settlement_period_id', $period->getKey())
            ->groupBy('e.type')
            ->selectRaw('e.type as type, COUNT(*) as items, SUM(si.amount_cents) as total')
            ->get()
            ->keyBy('type');

        $sum = fn (string $type): int => (int) ($rows->get($type)?->total ?? 0);

        $sales = $sum(PartnerLedgerEntry::TYPE_SALE);
        $commission = $sum(PartnerLedgerEntry::TYPE_COMMISSION);
        $refunds = $sum(PartnerLedgerEntry::TYPE_REFUND);
        $fees = $sum(PartnerLedgerEntry::TYPE_GATEWAY_FEE);
        $chargebacks = $sum(PartnerLedgerEntry::TYPE_CHARGEBACK);
        $adjustments = $sum(PartnerLedgerEntry::TYPE_ADJUSTMENT);
        $net = $sales + $commission + $refunds + $fees + $chargebacks + $adjustments;

        $carriedIn = (int) SettlementPeriod::query()
            ->where('organization_id', $period->organization_id)
            ->where('period_end', $start)
            ->value('carried_out_cents');

        $balance = $net + $carriedIn;
        $due = max(0, $balance);
        $nothingToPay = $due === 0;

        $period->forceFill([
            'sales_cents' => $sales,
            'commission_cents' => $commission,
            'refunds_cents' => $refunds,
            'gateway_fees_cents' => $fees,
            'chargebacks_cents' => $chargebacks,
            'adjustments_cents' => $adjustments,
            'net_cents' => $net,
            'carried_in_cents' => $carriedIn,
            'carried_out_cents' => min(0, $balance),
            'due_cents' => $due,
            'items_count' => (int) $rows->sum('items'),
            'payout_request_id' => null,
            'failure_reason' => null,
            'computed_at' => now(),
            // A period with nothing payable closes immediately; a negative result is carried forward.
            'status' => $nothingToPay ? SettlementPeriod::STATUS_NO_PAYOUT : SettlementPeriod::STATUS_PENDING,
            'submitted_at' => $nothingToPay ? now() : null,
            'transferred_at' => null,
        ])->save();

        return $period->refresh();
    }

    /**
     * @param  array<int, array{period: SettlementPeriod, amount_cents: int}>  $items
     */
    private function openPayout(Organization $organization, PayoutAccount $account, User $actor, array $items): PayoutRequest
    {
        $total = array_sum(array_map(fn (array $item) => (int) $item['amount_cents'], $items));

        if ($total < 1) {
            throw new BusinessRuleException('A payout must be greater than zero.');
        }

        $payout = PayoutRequest::create([
            'reference' => $this->newPayoutReference(),
            'organization_id' => $organization->getKey(),
            'payout_account_id' => $account->getKey(),
            'amount_cents' => $total,
            'currency' => $account->currency,
            'status' => PayoutRequest::STATUS_REQUESTED,
            'method' => PayoutRequest::METHOD_MANUAL,
            'requested_by' => $actor->getKey(),
            'requested_at' => now(),
        ]);

        foreach ($items as $item) {
            PayoutItem::create([
                'payout_request_id' => $payout->getKey(),
                'settlement_period_id' => $item['period']->getKey(),
                'amount_cents' => (int) $item['amount_cents'],
                'active_settlement_period_id' => $item['period']->getKey(),
            ]);
        }

        $payout->statusHistories()->create([
            'from_status' => null,
            'to_status' => PayoutRequest::STATUS_REQUESTED,
            'actor_user_id' => $actor->getKey(),
            'note' => 'Payout requested for '.count($items).' settlement period(s)',
        ]);

        return $payout;
    }

    /**
     * Apply a terminal payout state to its settlement periods and release the
     * one-active-payout reservation.
     */
    private function releaseReservations(PayoutRequest $payout, string $periodStatus, string $reason): void
    {
        $payout->items()->whereNotNull('active_settlement_period_id')->get()->each(function (PayoutItem $item) {
            $item->release();
        });

        SettlementPeriod::query()
            ->whereIn('id', $payout->items()->pluck('settlement_period_id'))
            ->lockForUpdate()
            ->get()
            ->each(function (SettlementPeriod $period) use ($periodStatus, $reason) {
                $from = $period->status;
                $period->forceFill([
                    'status' => $periodStatus,
                    'payout_request_id' => null,
                    'failure_reason' => $periodStatus === 'failed' ? $reason : null,
                ])->save();

                $period->statusHistories()->create([
                    'from_status' => $from,
                    'to_status' => $periodStatus,
                    'note' => $reason,
                ]);
            });
    }

    private function eachReservedPeriod(PayoutRequest $payout, callable $callback): void
    {
        SettlementPeriod::query()
            ->whereIn('id', $payout->items()->pluck('settlement_period_id'))
            ->lockForUpdate()
            ->get()
            ->each($callback);
    }

    private function assertNoActiveReservation(SettlementPeriod $period): void
    {
        $reserved = PayoutItem::query()
            ->where('settlement_period_id', $period->getKey())
            ->whereNotNull('active_settlement_period_id')
            ->exists();

        if ($reserved) {
            throw new BusinessRuleException('This settlement is reserved by an active payout.');
        }
    }

    /**
     * Eligible = not a payout entry, posted inside the window, not already claimed.
     *
     * @param  array{start: CarbonImmutable, end: CarbonImmutable}  $window
     */
    private function eligibleEntries(int $organizationId, array $window): QueryBuilder
    {
        [$from, $to] = $this->utcBounds($window);

        return DB::table('partner_ledger_entries as e')
            ->where('e.organization_id', $organizationId)
            ->where('e.type', '<>', PartnerLedgerEntry::TYPE_PAYOUT)
            ->where('e.created_at', '>=', $from)
            ->where('e.created_at', '<', $to)
            ->whereNotExists(function (QueryBuilder $q) {
                $q->selectRaw('1')->from('settlement_items as si')->whereColumn('si.partner_ledger_entry_id', 'e.id');
            });
    }

    /**
     * BR-101: expired or unverified legal documents block payouts. Returns the
     * verified default payout account.
     */
    public function assertPayoutEligible(Organization $organization): PayoutAccount
    {
        if ($organization->status !== Organization::STATUS_ACTIVE) {
            throw new BusinessRuleException('Payouts are blocked while the organization is not active.');
        }

        $documents = OrganizationDocument::query()
            ->where('organization_id', $organization->getKey())
            ->where('status', '!=', OrganizationDocument::STATUS_REJECTED)
            ->get();

        $hasVerified = $documents->contains(
            fn (OrganizationDocument $d) => $d->status === OrganizationDocument::STATUS_VERIFIED && ! $d->isExpired()
        );

        $blocked = $documents->contains(
            fn (OrganizationDocument $d) => $d->status === OrganizationDocument::STATUS_PENDING
                || $d->status === OrganizationDocument::STATUS_EXPIRED
                || $d->isExpired()
        );

        if (! $hasVerified || $blocked) {
            throw new BusinessRuleException('Payouts are blocked until the legal documents are verified and valid.');
        }

        $account = PayoutAccount::query()
            ->where('organization_id', $organization->getKey())
            ->where('is_default', true)
            ->where('status', PayoutAccount::STATUS_VERIFIED)
            ->first();

        if ($account === null) {
            throw new BusinessRuleException('The partner has no verified default payout account.');
        }

        return $account;
    }

    /**
     * @param  array{status?:string,from?:string,to?:string}  $filters
     */
    private function applyFilters(Builder $query, array $filters): Builder
    {
        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['from'])) {
            $query->where('period_start', '>=', $filters['from']);
        }

        if (! empty($filters['to'])) {
            $query->where('period_start', '<=', $filters['to']);
        }

        return $query;
    }

    /**
     * @param  array{start: CarbonImmutable, end: CarbonImmutable}  $window
     * @return array{0: string, 1: string}
     */
    private function utcBounds(array $window): array
    {
        return [
            $window['start']->utc()->toDateTimeString(),
            $window['end']->utc()->toDateTimeString(),
        ];
    }

    private function newPayoutReference(): string
    {
        do {
            $reference = 'PO-'.Str::upper(Str::random(10));
        } while (PayoutRequest::query()->where('reference', $reference)->exists());

        return $reference;
    }

    private function money(int $cents): string
    {
        return number_format($cents / 100, 2, '.', '');
    }

    private function timezone(): string
    {
        return (string) config('traway.settlement.timezone', 'UTC');
    }

    private function cycleDays(): int
    {
        return max(1, (int) config('traway.settlement.cycle_days', 15));
    }
}
