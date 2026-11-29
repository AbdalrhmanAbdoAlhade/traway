<?php

namespace App\Http\Controllers\Api\V1\Finance;

use App\Http\Controllers\Controller;
use App\Http\Resources\PayoutRequestResource;
use App\Http\Resources\SettlementPeriodResource;
use App\Models\Organization;
use App\Models\PayoutRequest;
use App\Models\SettlementPeriod;
use App\Services\Finance\SettlementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PartnerPayoutController extends Controller
{
    public function __construct(private readonly SettlementService $settlements) {}

    public function index(Request $request, Organization $organization): AnonymousResourceCollection
    {
        $validated = $request->validate([
            'status' => ['sometimes', 'in:requested,approved,processing,transferred,failed,rejected,cancelled'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $query = $this->settlements->payoutQuery(['organization_id' => $organization->getKey()] + $validated)
            ->latest('id');

        return PayoutRequestResource::collection($query->paginate($validated['per_page'] ?? 20));
    }

    public function available(Request $request, Organization $organization): AnonymousResourceCollection
    {
        return SettlementPeriodResource::collection(
            SettlementPeriod::query()
                ->forOrganization($organization)
                ->availableForPayout()
                ->orderBy('period_start')
                ->get()
        );
    }

    public function store(Request $request, Organization $organization): JsonResponse
    {
        $validated = $request->validate([
            'settlement_ids' => ['required', 'array', 'min:1'],
            'settlement_ids.*' => ['integer', 'exists:settlement_periods,id'],
        ]);

        $payout = $this->settlements->requestPayout(
            $organization,
            $request->user(),
            array_map('intval', $validated['settlement_ids']),
        );

        return (new PayoutRequestResource($payout->load(['organization', 'payoutAccount', 'items'])))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Request $request, Organization $organization, PayoutRequest $payout): PayoutRequestResource
    {
        abort_unless((int) $payout->organization_id === (int) $organization->getKey(), 404);

        return new PayoutRequestResource(
            $payout->load(['organization:id,name,type', 'payoutAccount', 'items.settlementPeriod'])
        );
    }

    public function cancel(Request $request, Organization $organization, PayoutRequest $payout): PayoutRequestResource
    {
        abort_unless((int) $payout->organization_id === (int) $organization->getKey(), 404);

        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:3', 'max:1000'],
        ]);

        return new PayoutRequestResource(
            $this->settlements->cancelPayout($payout, $request->user(), $validated['reason'])
        );
    }
}
