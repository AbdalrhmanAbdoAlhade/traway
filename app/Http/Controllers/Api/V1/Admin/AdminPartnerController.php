<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StorePartnerRequest;
use App\Models\Partner;
use App\Services\Admin\AdminPartnerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminPartnerController extends Controller
{
    public function __construct(private readonly AdminPartnerService $partnerService)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $tab = $request->input('tab', 'companies'); // companies | hotels | requests

        return response()->json([
            'counts' => $this->partnerService->counts(),
            'data' => $this->partnerService->list($tab, $request->only(['q', 'per_page'])),
        ]);
    }
      /** كل بيانات الشريك: الملفات، التأشيرات، الموظفين، البروفايل (شركات وفنادق) */
    public function show(Partner $partner): JsonResponse
    {
        return response()->json([
            'data' => $this->partnerService->details($partner),
        ]);
    }

    public function store(StorePartnerRequest $request): JsonResponse
    {
        [$partner, $owner] = $this->partnerService->create($request->validated());

        return response()->json([
            'message' => __('messages.partner_created'),
            'data' => ['partner' => $partner, 'owner_invited' => true],
        ], 201);
    }

    public function commission(Request $request, Partner $partner): JsonResponse
    {
        $validated = $request->validate(['commission_rate' => ['required', 'numeric', 'min:0', 'max:100']]);

        return response()->json(['message' => __('messages.commission_updated'), 'data' => $this->partnerService->updateCommission($partner, $validated['commission_rate'])]);
    }

    public function suspend(Request $request, Partner $partner): JsonResponse
    {
        return response()->json(['message' => __('messages.partner_suspended'), 'data' => $this->partnerService->suspend($partner)]);
    }

    public function activate(Request $request, Partner $partner): JsonResponse
    {
        return response()->json(['message' => __('messages.partner_activated'), 'data' => $this->partnerService->activate($partner)]);
    }
}
