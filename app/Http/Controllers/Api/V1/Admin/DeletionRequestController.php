<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\AccountDeletionRequestResource;
use App\Models\AccountDeletionRequest;
use App\Services\User\AccountDeletionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

class DeletionRequestController extends Controller
{
    public function __construct(private readonly AccountDeletionService $deletions) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $validated = $request->validate([
            'status' => ['sometimes', Rule::in([
                AccountDeletionRequest::STATUS_PENDING,
                AccountDeletionRequest::STATUS_CANCELLED,
                AccountDeletionRequest::STATUS_BLOCKED,
                AccountDeletionRequest::STATUS_ANONYMIZED,
            ])],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $query = AccountDeletionRequest::query()
            ->with('user:id,name,email,status')
            ->latest('id');

        if (! empty($validated['status'])) {
            $query->where('status', $validated['status']);
        }

        return AccountDeletionRequestResource::collection($query->paginate($validated['per_page'] ?? 20));
    }

    public function show(AccountDeletionRequest $deletionRequest): AccountDeletionRequestResource
    {
        return new AccountDeletionRequestResource(
            $deletionRequest->load('user:id,name,email,status,anonymized_at')
        );
    }

    /**
     * Resolve a blocked request: re-evaluate the obligations and anonymize when
     * the grace period has ended and nothing blocks it anymore.
     */
    public function process(Request $request, AccountDeletionRequest $deletionRequest): JsonResponse
    {
        if ($deletionRequest->status !== AccountDeletionRequest::STATUS_PENDING) {
            abort(422, 'Only a pending deletion request can be processed.');
        }

        if ($deletionRequest->grace_ends_at !== null && $deletionRequest->grace_ends_at->isFuture()) {
            abort(422, 'The grace period has not ended yet.');
        }

        $done = $this->deletions->anonymize((int) $deletionRequest->getKey(), $request->user());

        if (! $done) {
            return response()->json([
                'data' => new AccountDeletionRequestResource($deletionRequest->refresh()),
                'message' => 'The request is still blocked by a live obligation.',
            ], 422);
        }

        return response()->json([
            'data' => new AccountDeletionRequestResource($deletionRequest->refresh()),
            'message' => 'Account anonymized.',
        ]);
    }

    public function cancel(Request $request, AccountDeletionRequest $deletionRequest): AccountDeletionRequestResource
    {
        return new AccountDeletionRequestResource(
            $this->deletions->cancelRequest($deletionRequest, $request->user())
        );
    }
}
