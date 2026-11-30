<?php

namespace App\Http\Controllers\Api\V1\Customer;

use App\Http\Controllers\Controller;
use App\Services\Customer\CustomerFlightService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CustomerFlightController extends Controller
{
    public function __construct(private readonly CustomerFlightService $service)
    {
    }

    /** قائمة حجوزات طيران العميل (محمي) */
    public function myBookings(Request $request): JsonResponse
    {
        $request->validate([
            'status'   => ['nullable', 'in:pending,confirmed,completed,cancelled,refunded'],
            'q'        => ['nullable', 'string', 'max:100'],
            'per_page' => ['nullable', 'integer', 'min:5', 'max:50'],
        ]);

        return response()->json([
            'data' => $this->service->myBookings($request->user('customer'), $request->only(['status', 'q', 'per_page'])),
        ]);
    }

    /** تفاصيل حجز طيران (محمي) */
    public function showBooking(Request $request, int $id): JsonResponse
    {
        $booking = $this->service->showBooking($request->user('customer'), $id);

        return response()->json([
            'data' => $this->service->formatBooking($booking),
        ]);
    }

    /** إلغاء حجز طيران (محمي — Pending فقط) */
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
