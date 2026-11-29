<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\PayoutRequestResource;
use App\Models\PayoutRequest;
use App\Services\Finance\SettlementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

class PayoutController extends Controller
{
    public function __construct(private readonly SettlementService $settlements) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $validated = $request->validate([
            'status' => ['sometimes', Rule::in([
                PayoutRequest::STATUS_REQUESTED,
                PayoutRequest::STATUS_APPROVED,
                PayoutRequest::STATUS_PROCESSING,
                PayoutRequest::STATUS_TRANSFERRED,
                PayoutRequest::STATUS_FAILED,
                PayoutRequest::STATUS_REJECTED,
                PayoutRequest::STATUS_CANCELLED,
            ])],
            'organization_id' => ['sometimes', 'integer', 'exists:organizations,id'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $query = $this->settlements->payoutQuery($validated)->latest('id');

        return PayoutRequestResource::collection($query->paginate($validated['per_page'] ?? 20));
    }

    public function show(PayoutRequest $payout): PayoutRequestResource
    {
        return new PayoutRequestResource(
            $payout->load(['organization:id,name,type', 'payoutAccount', 'items.settlementPeriod'])
        );
    }

    public function approve(Request $request, PayoutRequest $payout): PayoutRequestResource
    {
        return new PayoutRequestResource($this->settlements->approvePayout($payout, $request->user()));
    }

    public function reject(Request $request, PayoutRequest $payout): PayoutRequestResource
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:3', 'max:1000'],
        ]);

        return new PayoutRequestResource($this->settlements->rejectPayout($payout, $request->user(), $validated['reason']));
    }

    public function startProcessing(Request $request, PayoutRequest $payout): PayoutRequestResource
    {
        $validated = $request->validate([
            'provider_payout_id' => ['nullable', 'string', 'max:100'],
        ]);

        return new PayoutRequestResource(
            $this->settlements->startPayoutProcessing($payout, $request->user(), $validated['provider_payout_id'] ?? null)
        );
    }

    public function markTransferred(Request $request, PayoutRequest $payout): PayoutRequestResource
    {
        $validated = $request->validate([
            'bank_reference' => ['nullable', 'string', 'max:100'],
            'receipt' => ['nullable', 'file', 'max:'.(int) config('traway.uploads.max_kb', 10240), 'mimes:pdf,jpg,jpeg,png'],
        ]);

        $path = $request->hasFile('receipt')
            ? $request->file('receipt')->store('payout-receipts/'.$payout->getKey(), 'local')
            : null;

        return new PayoutRequestResource(
            $this->settlements->markPayoutTransferred($payout, $request->user(), $validated['bank_reference'] ?? null, $path)
        );
    }

    public function markFailed(Request $request, PayoutRequest $payout): PayoutRequestResource
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:3', 'max:1000'],
        ]);

        return new PayoutRequestResource($this->settlements->markPayoutFailed($payout, $request->user(), $validated['reason']));
    }

    public function cancel(Request $request, PayoutRequest $payout): PayoutRequestResource
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:3', 'max:1000'],
        ]);

        return new PayoutRequestResource($this->settlements->cancelPayout($payout, $request->user(), $validated['reason']));
    }

    public function kpis(Request $request): JsonResponse
    {
        $rows = PayoutRequest::query()
            ->selectRaw('status, COUNT(*) as count, COALESCE(SUM(amount_cents), 0) as amount')
            ->groupBy('status')
            ->get();

        return response()->json(['data' => $rows]);
    }
}
