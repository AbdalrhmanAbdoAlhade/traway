<?php

namespace App\Http\Controllers\Api\V1\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\StoreHotelBookingRequest;
use App\Services\Customer\CustomerHotelService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CustomerHotelController extends Controller
{
    public function __construct(private readonly CustomerHotelService $service)
    {
    }

    /** قائمة الفنادق المنشورة (عام) */
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'q'        => ['nullable', 'string', 'max:100'],
            'city'     => ['nullable', 'string', 'max:100'],
            'stars'    => ['nullable', 'integer', 'min:1', 'max:5'],
            'amenity'  => ['nullable', 'string', 'max:50'],
            'per_page' => ['nullable', 'integer', 'min:5', 'max:50'],
        ]);

        return response()->json([
            'data' => $this->service->list($request->only(['q', 'city', 'stars', 'amenity', 'per_page'])),
        ]);
    }

    /** تفاصيل فندق + أنواع الغرف (عام) */
    public function show(int $id): JsonResponse
    {
        return response()->json([
            'data' => $this->service->show($id),
        ]);
    }

    /** التحقق من توفر الغرف في فترة (عام) */
    public function availability(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'check_in'  => ['required', 'date', 'after_or_equal:today'],
            'check_out' => ['required', 'date', 'after:check_in'],
        ]);

        return response()->json([
            'data' => $this->service->checkAvailability(
                $id,
                $request->input('check_in'),
                $request->input('check_out')
            ),
        ]);
    }

    /** إنشاء حجز فندق (محمي) */
    public function storeBooking(StoreHotelBookingRequest $request): JsonResponse
    {
        $booking = $this->service->createBooking($request->user('customer'), $request->validated());

        return response()->json([
            'message' => __('messages.hotel_booking_created'),
            'data'    => $this->service->formatBooking($booking),
        ], 201);
    }

    /** قائمة حجوزاتي (محمي) */
    public function myBookings(Request $request): JsonResponse
    {
        $request->validate([
            'status'   => ['nullable', 'in:pending,confirmed,checked_in,checked_out,cancelled'],
            'per_page' => ['nullable', 'integer', 'min:5', 'max:50'],
        ]);

        return response()->json([
            'data' => $this->service->myBookings($request->user('customer'), $request->only(['status', 'per_page'])),
        ]);
    }

    /** تفاصيل حجزي (محمي) */
    public function showBooking(Request $request, int $id): JsonResponse
    {
        $booking = $this->service->showBooking($request->user('customer'), $id);

        return response()->json([
            'data' => $this->service->formatBooking($booking),
        ]);
    }

    /** إلغاء حجزي (محمي) */
    public function cancelBooking(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $booking = $this->service->cancelBooking(
            $request->user('customer'),
            $id,
            $request->input('reason')
        );

        return response()->json([
            'message' => __('messages.booking_cancelled_ok'),
            'data'    => $this->service->formatBooking($booking),
        ]);
    }
}
