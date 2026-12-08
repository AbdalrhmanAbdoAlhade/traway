<?php

namespace App\Http\Controllers\Api\V1\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\StoreEsimOrderRequest;
use App\Services\Customer\CustomerEsimService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CustomerEsimController extends Controller
{
    public function __construct(private readonly CustomerEsimService $service)
    {
    }

    // ===== تصفّح الباقات (عام) =====

    /** قائمة باقات eSIM المنشورة */
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'q'           => ['nullable', 'string', 'max:100'],
            'country'     => ['nullable', 'string', 'max:100'],
            'country_iso' => ['nullable', 'string', 'size:2'],
            'sort'        => ['nullable', 'in:latest,price_asc,price_desc'],
            'per_page'    => ['nullable', 'integer', 'min:5', 'max:50'],
        ]);

        return response()->json([
            'data' => $this->service->list(
                $request->only(['q', 'country', 'country_iso', 'sort', 'per_page'])
            ),
        ]);
    }

    /** قائمة الدول المتاحة (للفلتر) */
    public function countries(): JsonResponse
    {
        return response()->json([
            'data' => $this->service->countries(),
        ]);
    }

    /** تفاصيل باقة */
    public function show(int $id): JsonResponse
    {
        return response()->json([
            'data' => $this->service->show($id),
        ]);
    }

    // ===== الشراء (محمي) =====

    /** شراء باقة (إنشاء order) */
    public function storeOrder(StoreEsimOrderRequest $request): JsonResponse
    {
        $order = $this->service->createOrder($request->user('customer'), $request->validated());

        return response()->json([
            'message' => __('messages.esim_order_created'),
            'data'    => $this->service->formatOrder($order),
        ], 201);
    }

    /** قائمة طلباتي */
    public function myOrders(Request $request): JsonResponse
    {
        $request->validate([
            'status'   => ['nullable', 'in:pending,active,closed,refunded'],
            'per_page' => ['nullable', 'integer', 'min:5', 'max:50'],
        ]);

        return response()->json([
            'data' => $this->service->myOrders($request->user('customer'), $request->only(['status', 'per_page'])),
        ]);
    }

    /** تفاصيل طلبي */
    public function showOrder(Request $request, int $id): JsonResponse
    {
        $order = $this->service->showOrder($request->user('customer'), $id);

        return response()->json([
            'data' => $this->service->formatOrder($order),
        ]);
    }
    /** التحقق من كود خصم لباقة eSIM */
    public function validateCoupon(Request $request): JsonResponse
    {
        $data = $request->validate([
            'esim_package_id' => ['required', 'integer'],
            'code'            => ['required', 'string', 'max:30'],
        ]);

        return response()->json([
            'message' => __('messages.esim_coupon_valid'),
            'data'    => $this->service->validateCoupon(
                $request->user('customer'),
                (int) $data['esim_package_id'],
                $data['code']
            ),
        ]);
    }
    /** إلغاء طلب (Pending فقط) */
    public function cancelOrder(Request $request, int $id): JsonResponse
    {
        $order = $this->service->cancelOrder($request->user('customer'), $id);

        return response()->json([
            'message' => __('messages.esim_order_cancelled'),
            'data'    => $this->service->formatOrder($order),
        ]);
    }
}
