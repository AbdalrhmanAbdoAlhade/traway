<?php

namespace App\Http\Controllers\Api\V1\Finance;

use App\Http\Controllers\Controller;
use App\Http\Requests\Finance\SavePayoutAccountRequest;
use App\Http\Resources\PayoutAccountResource;
use App\Models\Organization;
use App\Models\PayoutAccount;
use App\Services\Finance\PayoutAccountService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PayoutAccountController extends Controller
{
    public function __construct(private readonly PayoutAccountService $accounts) {}

    public function index(Request $request, Organization $organization): AnonymousResourceCollection
    {
        $this->authorize('viewAny', PayoutAccount::class);

        return PayoutAccountResource::collection(
            $this->accounts->query($organization)->orderByDesc('is_default')->latest('id')->get()
        );
    }

    public function store(SavePayoutAccountRequest $request, Organization $organization): JsonResponse
    {
        $this->authorize('create', PayoutAccount::class);

        $account = $this->accounts->create($organization, $request->validated(), $request->user());

        return (new PayoutAccountResource($account))->response()->setStatusCode(201);
    }

    public function update(SavePayoutAccountRequest $request, Organization $organization, PayoutAccount $account): PayoutAccountResource
    {
        $this->authorize('update', $account);

        return new PayoutAccountResource($this->accounts->update($account, $request->validated(), $request->user()));
    }

    public function makeDefault(Request $request, Organization $organization, PayoutAccount $account): PayoutAccountResource
    {
        $this->authorize('update', $account);

        return new PayoutAccountResource($this->accounts->makeDefault($account));
    }

    public function destroy(Request $request, Organization $organization, PayoutAccount $account): JsonResponse
    {
        $this->authorize('delete', $account);

        $this->accounts->delete($account);

        return response()->json(['message' => 'Payout account removed.']);
    }

    public function verify(Request $request, Organization $organization, PayoutAccount $account): PayoutAccountResource
    {
        $this->authorize('verify', $account);

        $validated = $request->validate([
            'status' => ['required', 'in:verified,rejected'],
            'rejection_reason' => ['nullable', 'string', 'max:500'],
        ]);

        return new PayoutAccountResource(
            $this->accounts->verify($account, $request->user(), $validated['status'], $validated['rejection_reason'] ?? null)
        );
    }
}
