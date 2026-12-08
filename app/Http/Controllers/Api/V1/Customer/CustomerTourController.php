<?php

namespace App\Http\Controllers\Api\V1\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\StoreTourBookingRequest;
use App\Services\Customer\CustomerTourService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CustomerTourController extends Controller
{
    public function __construct(private readonly CustomerTourService $service)
    {
    }

    /** قائمة الرحلات المنشورة (عام) */
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'q'           => ['nullable', 'string', 'max:100'],
            'destination' => ['nullable', 'string', 'max:100'],
            'type'        => ['nullable', 'string'],
            'min_price'   => ['nullable', 'numeric', 'min:0'],
            'max_price'   => ['nullable', 'numeric', 'min:0'],
            'featured'    => ['nullable', 'in:true,false,1,0'],
            'sort'        => ['nullable', 'in:latest,price_asc,price_desc,popular,top_rated'],
            'per_page'    => ['nullable', 'integer', 'min:5', 'max:50'],
        ]);

        return response()->json([
            'data' => $this->service->list($request->only(['q', 'destination', 'type', 'min_price', 'max_price', 'featured', 'sort', 'per_page'])),
        ]);
    }

    /** قائمة الوجهات المتاحة (عام) */
    public function destinations(): JsonResponse
    {
        return response()->json([
            'data' => $this->service->destinations(),
        ]);
    }

    /** تفاصيل رحلة (عام) */
    public function show(int $id): JsonResponse
    {
        return response()->json([
            'data' => $this->service->show($id),
        ]);
    }

    /** إنشاء حجز رحلة (محمي) */
    public function storeBooking(StoreTourBookingRequest $request): JsonResponse
    {
        $booking = $this->service->createBooking($request->user('customer'), $request->validated());

        return response()->json([
            'message' => __('messages.tour_booking_created'),
            'data'    => $this->service->formatBooking($booking),
        ], 201);
    }

    /** قائمة حجوزاتي (محمي) */
    public function myBookings(Request $request): JsonResponse
    {
        $request->validate([
            'status'   => ['nullable', 'in:pending,confirmed,cancelled'],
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
