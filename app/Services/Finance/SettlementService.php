<?php

namespace App\Services\Finance;

use App\Exceptions\BusinessRuleException;
use App\Models\Organization;
use App\Models\OrganizationDocument;
use App\Models\PartnerLedgerEntry;
use App\Models\PayoutAccount;
use App\Models\PayoutRequest;
use App\Models\SettlementPeriod;
use App\Models\SettlementItem;
use App\Models\User;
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
 */
class SettlementService
{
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
    | Lifecycle: submit -> transfer | fail
    |--------------------------------------------------------------------------
    */

    /**
     * Starts the transfer: creates a manual payout request and freezes the period.
     * Platform staff execute the transfer outside Traway (gateway payouts are unverified).
     */
    public function submit(SettlementPeriod $period, User $actor): SettlementPeriod
    {
        return DB::transaction(function () use ($period, $actor) {
            $locked = SettlementPeriod::query()->lockForUpdate()->findOrFail($period->getKey());

            if (! $locked->isOpen()) {
                throw new BusinessRuleException('Only a pending or failed settlement can be submitted for transfer.');
            }

            if ($locked->due_cents < 1) {
                throw new BusinessRuleException('There is nothing to transfer for this settlement.');
            }

            $organization = Organization::query()->findOrFail($locked->organization_id);
            $account = $this->assertPayoutEligible($organization);

            $payout = PayoutRequest::create([
                'reference' => $this->newPayoutReference(),
                'organization_id' => $organization->getKey(),
                'payout_account_id' => $account->getKey(),
                'amount_cents' => $locked->due_cents,
                'status' => PayoutRequest::STATUS_PROCESSING,
                'method' => PayoutRequest::METHOD_MANUAL,
                'requested_by' => $actor->getKey(),
            ]);

            $payout->statusHistories()->create([
                'from_status' => null,
                'to_status' => PayoutRequest::STATUS_PROCESSING,
                'actor_user_id' => $actor->getKey(),
                'note' => 'Settlement '.$this->label($locked),
            ]);

            $locked->forceFill([
                'status' => SettlementPeriod::STATUS_PROCESSING,
                'payout_request_id' => $payout->getKey(),
                'submitted_at' => now(),
                'failure_reason' => null,
            ])->save();

            return $locked->refresh();
        });
    }

    /**
     * The only closure of a period (BR-099). Posts the negative payout entry so
     * SUM(ledger) reflects the money that left.
     */
    public function markTransferred(SettlementPeriod $period, User $actor, ?string $providerPayoutId = null): SettlementPeriod
    {
        return DB::transaction(function () use ($period, $actor, $providerPayoutId) {
            $locked = SettlementPeriod::query()->lockForUpdate()->findOrFail($period->getKey());

            if ($locked->status !== SettlementPeriod::STATUS_PROCESSING || $locked->payout_request_id === null) {
                throw new BusinessRuleException('Only a settlement being processed can be marked as transferred.');
            }

            $payout = PayoutRequest::query()->lockForUpdate()->findOrFail($locked->payout_request_id);

            $payout->forceFill([
                'status' => PayoutRequest::STATUS_TRANSFERRED,
                'processed_by' => $actor->getKey(),
                'transferred_at' => now(),
                'provider_payout_id' => $providerPayoutId,
            ])->save();

            $payout->statusHistories()->create([
                'from_status' => PayoutRequest::STATUS_PROCESSING,
                'to_status' => PayoutRequest::STATUS_TRANSFERRED,
                'actor_user_id' => $actor->getKey(),
            ]);

            PartnerLedgerEntry::create([
                'organization_id' => $locked->organization_id,
                'entry_key' => 'payout:'.$payout->getKey(),
                'type' => PartnerLedgerEntry::TYPE_PAYOUT,
                'amount_cents' => -1 * (int) $locked->due_cents,
                'payout_request_id' => $payout->getKey(),
                'description' => 'Settlement '.$this->label($locked),
                'created_by' => $actor->getKey(),
            ]);

            $locked->forceFill([
                'status' => SettlementPeriod::STATUS_TRANSFERRED,
                'transferred_at' => now(),
            ])->save();

            return $locked->refresh();
        });
    }

    /**
     * Items stay linked so the failed numbers remain visible; the period can be
     * recomputed or submitted again, which creates a new payout request.
     */
    public function markFailed(SettlementPeriod $period, User $actor, string $reason): SettlementPeriod
    {
        return DB::transaction(function () use ($period, $actor, $reason) {
            $locked = SettlementPeriod::query()->lockForUpdate()->findOrFail($period->getKey());

            if ($locked->status !== SettlementPeriod::STATUS_PROCESSING || $locked->payout_request_id === null) {
                throw new BusinessRuleException('Only a settlement being processed can be marked as failed.');
            }

            $payout = PayoutRequest::query()->lockForUpdate()->findOrFail($locked->payout_request_id);

            $payout->forceFill([
                'status' => PayoutRequest::STATUS_FAILED,
                'processed_by' => $actor->getKey(),
                'failure_reason' => $reason,
            ])->save();

            $payout->statusHistories()->create([
                'from_status' => PayoutRequest::STATUS_PROCESSING,
                'to_status' => PayoutRequest::STATUS_FAILED,
                'actor_user_id' => $actor->getKey(),
                'note' => $reason,
            ]);

            $locked->forceFill([
                'status' => SettlementPeriod::STATUS_FAILED,
                'failure_reason' => $reason,
            ])->save();

            return $locked->refresh();
        });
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
                ."COALESCE(SUM(CASE WHEN status = 'processing' THEN due_cents ELSE 0 END), 0) as processing_due, "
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

        return DB::transaction(function () use ($organization, $window, $start, $end) {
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
            'status' => $nothingToPay ? SettlementPeriod::STATUS_TRANSFERRED : SettlementPeriod::STATUS_PENDING,
            'submitted_at' => $nothingToPay ? now() : null,
            'transferred_at' => $nothingToPay ? now() : null,
        ])->save();

        return $period->refresh();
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
    private function assertPayoutEligible(Organization $organization): PayoutAccount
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

    private function label(SettlementPeriod $period): string
    {
        return CarbonImmutable::parse($period->period_start)->toDateString()
            .' to '.CarbonImmutable::parse($period->period_end)->subDay()->toDateString();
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