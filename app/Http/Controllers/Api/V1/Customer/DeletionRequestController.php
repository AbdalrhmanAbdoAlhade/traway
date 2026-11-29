<?php

namespace App\Http\Controllers\Api\V1\Customer;

use App\Http\Controllers\Controller;
use App\Http\Resources\AccountDeletionRequestResource;
use App\Models\AccountDeletionRequest;
use App\Services\Support\NotificationService;
use App\Services\User\AccountDeletionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DeletionRequestController extends Controller
{
    public function __construct(
        private readonly AccountDeletionService $deletions,
        private readonly NotificationService $notifications,
    ) {}

    public function show(Request $request): JsonResponse
    {
        $deletion = $request->user()->deletionRequests()->latest('id')->first();

        return response()->json([
            'data' => $deletion === null ? null : new AccountDeletionRequestResource($deletion),
        ]);
    }

    /**
     * Opening a request is not a deletion: it waits for the grace period.
     * Live obligations refuse it with the blocking reason.
     */
    public function store(Request $request): JsonResponse
    {
        $deletion = $this->deletions->request($request->user());

        if ($deletion->status === AccountDeletionRequest::STATUS_PENDING) {
            $this->notifications->sendToPlatformStaff(
                'deletion_request',
                'Account deletion requested',
                $request->user()->name.' requested account deletion.',
                [
                    'deletion_request_id' => $deletion->id,
                    'target' => ['screen' => 'AdminCustomers', 'id' => $request->user()->getKey()],
                ],
            );
        }

        $status = $deletion->status === AccountDeletionRequest::STATUS_BLOCKED ? 422 : 202;

        return response()->json([
            'data' => new AccountDeletionRequestResource($deletion),
            'blocked_reasons' => $deletion->status === AccountDeletionRequest::STATUS_BLOCKED
                ? $this->deletions->blockReasons($request->user())
                : [],
            'message' => $deletion->status === AccountDeletionRequest::STATUS_BLOCKED
                ? 'The account cannot be deleted while it has live obligations.'
                : 'Your account will be anonymized after the grace period. You can cancel any time before then.',
        ], $status);
    }

    public function destroy(Request $request): JsonResponse
    {
        $deletion = $this->deletions->cancel($request->user());

        return response()->json([
            'data' => new AccountDeletionRequestResource($deletion),
            'message' => 'Account deletion cancelled.',
        ]);
    }
}
