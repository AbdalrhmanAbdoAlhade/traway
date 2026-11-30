<?php

namespace App\Http\Controllers\Api\V1\Customer;

use App\Http\Controllers\Controller;
use App\Services\Customer\CustomerHomeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CustomerHomeController extends Controller
{
    public function __construct(private readonly CustomerHomeService $home)
    {
    }

    /**
     * الصفحة الرئيسية للعميل:
     *   - banners (سلايدر)
     *   - promotions (عروض نشطة)
     *   - featured_packages (باقات مميزة)
     *   - destinations (وجهات شائعة)
     *   - promo_codes (أكواد خصم صالحة)
     *   - quick_stats + favorites_ids (لو العميل مسجّل الدخول)
     *
     * الـ endpoint عام (لا يتطلب auth) لكن لو العميل مسجّل، تُضاف له
     * الـ quick_stats + favorites_ids.
     */
    public function index(Request $request): JsonResponse
    {
        // العميل المسجّل (لو موجود) — middleware auth:customer optional
        $customer = $request->user('customer');

        return response()->json([
            'data' => $this->home->home($customer),
        ]);
    }
}
