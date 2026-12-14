<?php

namespace App\Http\Controllers\Api\V1\Company;

use App\Enums\TripStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Trip\StoreTripRequest;
use App\Http\Requests\Trip\UpdateTripRequest;
use App\Http\Resources\TripResource;
use App\Models\Trip;
use App\Services\TripService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TripController extends Controller
{
    public function __construct(private readonly TripService $tripService)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $trips = $this->tripService->list($request->user(), $request->only(['status', 'q', 'per_page']));

        return TripResource::collection($trips)->additional([
            'counts' => $this->tripService->statusCounts($request->user()),
        ])->response();
    }

    public function store(StoreTripRequest $request): JsonResponse
    {
        return response()->json([
            'message' => __('messages.trip_created'),
            'data' => new TripResource($this->tripService->create($request->user(), $request->validated())),
        ], 201);
    }

    public function show(Request $request, Trip $trip): JsonResponse
    {
        abort_unless($trip->partner_id === $request->user()->partner_id, 404);

        return (new TripResource($trip->load(['images', 'departures', 'itineraries'])))->response();
    }

    public function update(UpdateTripRequest $request, Trip $trip): JsonResponse
    {
        return response()->json([
            'message' => __('messages.trip_updated'),
            'data' => new TripResource($this->tripService->update($request->user(), $trip, $request->validated())),
        ]);
    }

    public function destroy(Request $request, Trip $trip): JsonResponse
    {
        $this->tripService->delete($request->user(), $trip);

        return response()->json(['message' => __('messages.trip_deleted')]);
    }

    public function changeStatus(Request $request, Trip $trip): JsonResponse
    {
        $validated = $request->validate(['status' => ['required', 'string']]);
        $trip = $this->tripService->changeStatus($request->user(), $trip, TripStatus::from($validated['status']));

        return response()->json(['message' => __('messages.trip_status_updated'), 'data' => new TripResource($trip)]);
    }
}
