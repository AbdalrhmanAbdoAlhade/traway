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
        $data = $request->validate(['decision' => ['required', 'in:approve,reject']]);

        if ($trip->status !== TripStatus::PendingReview) {
            abort(422, 'هذه الرحلة ليست بانتظار المراجعة.');
        }

        $trip->update([
            'status' => $data['decision'] === 'approve' ? TripStatus::Published : TripStatus::Draft,
            'published_at' => $data['decision'] === 'approve' ? now() : null,
        ]);

        return response()->json(['message' => __('messages.trip_reviewed'), 'data' => new TripResource($trip->fresh())]);
    }
}
