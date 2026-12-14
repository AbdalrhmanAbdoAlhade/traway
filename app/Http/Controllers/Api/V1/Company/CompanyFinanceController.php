<?php

namespace App\Http\Controllers\Api\V1\Company;

use App\Http\Controllers\Controller;
use App\Services\PartnerFinanceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * صفحة المالية الخاصة بالشركة السياحية.
 *
 * تعرض للمالك/الموظف الماليات الخاصة بشركته فقط — مفاتيح الكروت،
 * الرسم البياني للمبيعات، تفصيل الإيرادات حسب نوع الخدمة، وكشوف التحويل.
 */
class CompanyFinanceController extends Controller
{
    public function __construct(private readonly PartnerFinanceService $finance)
    {
    }

    /** الكروت + الرسم البياني + تفصيل الإيرادات حسب الخدمة */
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'days' => ['nullable', 'integer', 'min:7', 'max:90'],
        ]);

        $user = $request->user();
        $days = (int) ($request->input('days', 14));

        return response()->json([
            'data' => [
                'stats' => $this->finance->stats($user),
                'chart' => $this->finance->chart($user, $days),
                'breakdown' => $this->finance->breakdown($user),
            ],
        ]);
    }

    /** كشوف التحويل الخاصة بهذه الشركة */
    public function payouts(Request $request): JsonResponse
    {
        $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:pending,paid,cancelled'],
            'per_page' => ['nullable', 'integer', 'min:5', 'max:100'],
        ]);

        return response()->json([
            'data' => $this->finance->payouts($request->user(), $request->only(['q', 'status', 'per_page'])),
        ]);
    }

    /** تفاصيل كشف تحويل واحد (يجب أن يخص نفس الشركة) */
    public function show(Request $request, int $payout): JsonResponse
    {
        $row = $this->finance->payout($request->user(), $payout);

        if (! $row) {
            return response()->json([
                'message' => __('messages.payout_not_found'),
            ], 404);
        }

        return response()->json(['data' => $row]);
    }
}