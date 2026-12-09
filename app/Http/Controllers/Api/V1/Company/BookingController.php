<?php

namespace App\Http\Controllers\Api\V1\Company;

use App\Http\Controllers\Controller;
use App\Http\Requests\Booking\StoreBookingRequest;
use App\Http\Resources\BookingResource;
use App\Models\Booking;
use App\Services\BookingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BookingController extends Controller
{
    public function __construct(private readonly BookingService $bookingService)
    {
    }

    public function index(Request $request): JsonResponse
    {
        return BookingResource::collection(
            $this->bookingService->list($request->user(), $request->only(['status', 'trip_id', 'q', 'per_page']))
        )->response();
    }

    public function store(StoreBookingRequest $request): JsonResponse
    {
        return response()->json([
            'message' => __('messages.booking_created'),
            'data' => new BookingResource($this->bookingService->create($request->user(), $request->validated())),
        ], 201);
    }

    public function show(Request $request, Booking $booking): JsonResponse
    {
        abort_unless($booking->partner_id === $request->user()->partner_id, 404);

        return new BookingResource($booking->load(['trip', 'departure']));
    }
public function verifyQr(Request $request): JsonResponse
{
    $data = $request->validate([
        'token' => ['required', 'string', 'size:64'],
    ]);

    $booking = $this->bookingService->verifyQr(
        $request->user(),
        $data['token']
    );

    return response()->json([
        'message' => 'تم التحقق من رمز الحجز.',
        'data' => new BookingResource($booking),
    ]);
}
    public function confirm(Request $request, Booking $booking): JsonResponse
    {
        return response()->json(['message' => __('messages.booking_confirmed'), 'data' => new BookingResource($this->bookingService->confirm($request->user(), $booking))]);
    }

    public function cancel(Request $request, Booking $booking): JsonResponse
    {
        return response()->json(['message' => __('messages.booking_cancelled_ok'), 'data' => new BookingResource($this->bookingService->cancel($request->user(), $booking))]);
    }
}
