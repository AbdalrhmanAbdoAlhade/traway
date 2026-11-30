<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Partner;
use App\Models\PartnerPayout;
use App\Services\Admin\AdminFinanceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminFinanceController extends Controller
{
    public function __construct(
        private readonly AdminFinanceService $financeService
    ) {
    }

    /** الكروت + جدول أرصدة الشركاء */
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'type' => ['nullable', 'in:tourism_company,hotel'],
            'per_page' => ['nullable', 'integer', 'min:5', 'max:100'],
        ]);

        return response()->json([
            'stats' => $this->financeService->stats(),
            'data' => $this->financeService->partnerBalances($request->only(['q', 'type', 'per_page'])),
        ]);
    }

    /** قائمة كشوف التحويل */
    public function payouts(Request $request): JsonResponse
    {
        $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:pending,paid,cancelled'],
            'partner_id' => ['nullable', 'integer', 'exists:partners,id'],
            'per_page' => ['nullable', 'integer', 'min:5', 'max:100'],
        ]);

        return response()->json([
            'data' => $this->financeService->payouts($request->only(['q', 'status', 'partner_id', 'per_page'])),
        ]);
    }

    /** إنشاء كشف تحويل */
    public function storePayout(Request $request): JsonResponse
    {
        $data = $request->validate([
            'partner_id' => ['required', 'exists:partners,id'],
            'period_from' => ['required', 'date'],
            'period_to' => ['required', 'date', 'after_or_equal:period_from'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $payout = $this->financeService->createPayout(
            Partner::findOrFail($data['partner_id']),
            $data
        );

        return response()->json([
            'message' => __('messages.payout_created'),
            'data' => $payout,
        ], 201);
    }

    public function markPaid(Request $request, PartnerPayout $payout): JsonResponse
    {
        $data = $request->validate([
            'payment_reference' => ['required', 'string', 'max:100'],
        ]);

        return response()->json([
            'message' => __('messages.payout_marked_paid'),
            'data' => $this->financeService->markPaid($payout, $data['payment_reference']),
        ]);
    }

    public function cancelPayout(PartnerPayout $payout): JsonResponse
    {
        return response()->json([
            'message' => __('messages.payout_cancelled'),
            'data' => $this->financeService->cancel($payout),
        ]);
    }
}
