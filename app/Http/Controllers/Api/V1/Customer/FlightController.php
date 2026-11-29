<?php

namespace App\Http\Controllers\Api\V1\Customer;

use App\Contracts\Providers\FlightProvider;
use App\Http\Controllers\Controller;
use App\Http\Resources\BookingResource;
use App\Models\Booking;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FlightController extends Controller
{
    public function __construct(private readonly FlightProvider $flights) {}

    /**
     * No flight provider is connected. Return an honest 503 instead of a
     * fabricated itinerary or fare.
     */
    public function search(Request $request): JsonResponse
    {
        $this->flights->search($request->all());

        return response()->json(['data' => []]);
    }

    public function index(Request $request): JsonResponse
    {
        $bookings = Booking::query()
            ->where('user_id', $request->user()->getKey())
            ->where('service', Booking::SERVICE_FLIGHT)
            ->with(['flight.segments', 'flight.passengers', 'payments'])
            ->latest('id')
            ->paginate(20);

        return BookingResource::collection($bookings)->response();
    }

    public function show(Request $request, Booking $booking): BookingResource
    {
        abort_unless(
            (int) $booking->user_id === (int) $request->user()->getKey()
                && $booking->service === Booking::SERVICE_FLIGHT,
            404
        );

        return new BookingResource($booking->load(['flight.segments', 'flight.passengers', 'payments', 'refunds']));
    }
}
