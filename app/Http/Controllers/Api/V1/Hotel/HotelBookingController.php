<?php

namespace App\Http\Controllers\Api\V1\Hotel;

use App\Http\Controllers\Controller;
use App\Http\Requests\Hotel\StoreHotelBookingRequest;
use App\Http\Resources\HotelBookingResource;
use App\Models\HotelBooking;
use App\Services\HotelBookingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class HotelBookingController extends Controller
{
    public function __construct(private readonly HotelBookingService $bookingService)
    {
    }

    public function index(Request $request): JsonResponse
    {
        return HotelBookingResource::collection(
            $this->bookingService->list($request->user(), $request->only(['status', 'source', 'q', 'per_page']))
        )->response();
    }

    public function store(StoreHotelBookingRequest $request): JsonResponse
    {
        return response()->json([
            'message' => __('messages.hotel_booking_created'),
            'data' => new HotelBookingResource($this->bookingService->create($request->user(), $request->validated())),
        ], 201);
    }

    public function show(Request $request, HotelBooking $hotelBooking): JsonResponse
    {
        abort_unless($hotelBooking->partner_id === $request->user()->partner_id, 404);

        return new HotelBookingResource($hotelBooking->load(['roomType', 'room']));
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
        'data' => new HotelBookingResource($booking),
    ]);
}

    public function confirm(Request $request, HotelBooking $hotelBooking): JsonResponse
    {
        return response()->json(['message' => __('messages.hotel_booking_confirmed'), 'data' => new HotelBookingResource($this->bookingService->confirm($request->user(), $hotelBooking))]);
    }

    public function checkIn(Request $request, HotelBooking $hotelBooking): JsonResponse
    {
        $request->validate(['room_id' => ['nullable', 'exists:rooms,id']]);

        return response()->json(['message' => __('messages.guest_checked_in'), 'data' => new HotelBookingResource($this->bookingService->checkIn($request->user(), $hotelBooking, $request->input('room_id')))]);
    }

    public function checkOut(Request $request, HotelBooking $hotelBooking): JsonResponse
    {
        return response()->json(['message' => __('messages.guest_checked_out'), 'data' => new HotelBookingResource($this->bookingService->checkOut($request->user(), $hotelBooking))]);
    }

    public function cancel(Request $request, HotelBooking $hotelBooking): JsonResponse
    {
        return response()->json(['message' => __('messages.hotel_booking_cancelled'), 'data' => new HotelBookingResource($this->bookingService->cancel($request->user(), $hotelBooking))]);
    }
}
