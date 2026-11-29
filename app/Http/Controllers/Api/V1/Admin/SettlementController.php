<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\SettlementPeriodResource;
use App\Models\Organization;
use App\Models\PayoutRequest;
use App\Models\SettlementPeriod;
use App\Services\Finance\SettlementService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SettlementController extends Controller
{
    private const STATUSES = [
        SettlementPeriod::STATUS_PENDING,
        SettlementPeriod::STATUS_RESERVED,
        SettlementPeriod::STATUS_PROCESSING,
        SettlementPeriod::STATUS_TRANSFERRED,
        SettlementPeriod::STATUS_FAILED,
        SettlementPeriod::STATUS_NO_PAYOUT,
        SettlementPeriod::STATUS_CANCELLED,
    ];

    public function __construct(private readonly SettlementService $settlements) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $validated = $request->validate([
            'status' => ['sometimes', Rule::in(self::STATUSES)],
            'organization_id' => ['sometimes', 'integer', 'exists:organizations,id'],
            'from' => ['sometimes', 'date_format:Y-m-d'],
            'to' => ['sometimes', 'date_format:Y-m-d'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $query = $this->settlements->adminQuery($validated);

        return SettlementPeriodResource::collection(
            $this->settlements->paginate($query, $validated['per_page'] ?? 20)
        );
    }

    public function kpis(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['sometimes', Rule::in(self::STATUSES)],
            'organization_id' => ['sometimes', 'integer', 'exists:organizations,id'],
            'from' => ['sometimes', 'date_format:Y-m-d'],
            'to' => ['sometimes', 'date_format:Y-m-d'],
        ]);

        return response()->json([
            'data' => $this->settlements->adminKpis($this->settlements->adminQuery($validated)),
        ]);
    }

    public function show(SettlementPeriod $settlement): SettlementPeriodResource
    {
        return new SettlementPeriodResource(
            $settlement->load([
                'organization:id,name,type',
                'payoutRequest:id,reference,status,transferred_at',
                'items.entry',
            ])
        );
    }

    public function compute(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'organization_id' => ['required', 'integer', 'exists:organizations,id'],
            'date' => ['required', 'date_format:Y-m-d'],
        ]);

        $organization = Organization::query()->findOrFail((int) $validated['organization_id']);

        $period = $this->settlements->computeForDate(
            $organization,
            CarbonImmutable::parse($validated['date']),
            $request->user(),
        );

        return (new SettlementPeriodResource($period))->response()->setStatusCode(201);
    }

    public function recompute(Request $request, SettlementPeriod $settlement): SettlementPeriodResource
    {
        return new SettlementPeriodResource($this->settlements->recompute($settlement));
    }

    public function submit(Request $request, SettlementPeriod $settlement): SettlementPeriodResource
    {
        return new SettlementPeriodResource($this->settlements->submit($settlement, $request->user()));
    }

    public function markTransferred(Request $request, SettlementPeriod $settlement): SettlementPeriodResource
    {
        $validated = $request->validate([
            'bank_reference' => ['nullable', 'string', 'max:100'],
            'receipt' => ['nullable', 'file', 'max:'.(int) config('traway.uploads.max_kb', 10240), 'mimes:pdf,jpg,jpeg,png'],
        ]);

        $path = $request->hasFile('receipt')
            ? $request->file('receipt')->store('payout-receipts/'.$settlement->getKey(), 'local')
            : null;

        $period = SettlementPeriod::query()->findOrFail($settlement->getKey());

        if ($period->payout_request_id === null) {
            abort(422, 'This settlement has no payout request.');
        }

        $payout = PayoutRequest::query()->findOrFail($period->payout_request_id);

        $this->settlements->markPayoutTransferred(
            $payout,
            $request->user(),
            $validated['bank_reference'] ?? null,
            $path,
        );

        return new SettlementPeriodResource($period->refresh());
    }

    public function markFailed(Request $request, SettlementPeriod $settlement): SettlementPeriodResource
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:3', 'max:1000'],
        ]);

        return new SettlementPeriodResource(
            $this->settlements->markFailed($settlement, $request->user(), $validated['reason'])
        );
    }

    public function export(Request $request): StreamedResponse
    {
        $validated = $request->validate([
            'status' => ['sometimes', Rule::in(self::STATUSES)],
            'organization_id' => ['sometimes', 'integer', 'exists:organizations,id'],
            'from' => ['sometimes', 'date_format:Y-m-d'],
            'to' => ['sometimes', 'date_format:Y-m-d'],
        ]);

        $columns = $this->settlements->exportColumns(true);
        $rows = $this->settlements->exportRows($this->settlements->adminQuery($validated), true);

        return response()->streamDownload(function () use ($columns, $rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $columns);

            foreach ($rows as $row) {
                fputcsv($out, array_map(
                    fn ($v) => is_string($v) && $v !== '' && in_array($v[0], ['=', '+', '-', '@'], true) ? "'".$v : $v,
                    $row
                ));
            }

            fclose($out);
        }, 'settlements-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
