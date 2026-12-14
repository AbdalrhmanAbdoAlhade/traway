<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Enums\TripStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\TripResource;
use App\Models\Trip;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TripReviewController extends Controller
{
    public function review(Request $request, Trip $trip): JsonResponse
    {
        $data = $request->validate([
            'decision' => ['required', 'in:approve,reject'],
            'reason'   => ['required_if:decision,reject', 'nullable', 'string', 'max:500'],
        ]);

        if ($trip->status !== TripStatus::PendingReview) {
            abort(422, 'هذه الرحلة ليست بانتظار المراجعة.');
        }

        $approved = $data['decision'] === 'approve';

        $trip->update([
            'status'           => $approved ? TripStatus::Published : TripStatus::Draft,
            'published_at'     => $approved ? now() : null,
            'rejection_reason' => $approved ? null : $data['reason'],
        ]);

        return response()->json([
            'message' => __('messages.trip_reviewed'),
            'data'    => new TripResource($trip->fresh()),
        ]);
    }
}