<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\PartnerRequest\RejectPartnerRequestRequest;
use App\Http\Resources\PartnerRequestResource;
use App\Models\PartnerRequest;
use App\Services\PartnerRequestService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PartnerRequestController extends Controller
{
    public function __construct(private readonly PartnerRequestService $partnerRequestService)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $requests = PartnerRequest::query()
            ->when($request->query('status'), fn ($q, $status) => $q->where('status', $status))
            ->when($request->query('type'), fn ($q, $type) => $q->where('type', $type))
            ->latest()
            ->paginate($request->integer('per_page', 15));

        return PartnerRequestResource::collection($requests)->response();
    }

    public function show(PartnerRequest $partnerRequest): JsonResponse
    {
        return response()->json([
            'data' => new PartnerRequestResource($partnerRequest->load('documents')),
        ]);
    }

    public function approve(Request $request, PartnerRequest $partnerRequest): JsonResponse
    {
        $result = $this->partnerRequestService->approve($partnerRequest, $request->user());

        return response()->json([
            'message' => 'تمت الموافقة وإرسال رابط التفعيل لصاحب الحساب.',
            'data' => new PartnerRequestResource($result),
        ]);
    }

    public function reject(RejectPartnerRequestRequest $request, PartnerRequest $partnerRequest): JsonResponse
    {
        $result = $this->partnerRequestService->reject(
            $partnerRequest,
            $request->user(),
            $request->validated('reason')
        );

        return response()->json([
            'message' => 'تم رفض الطلب وإبلاغ مقدّم الطلب.',
            'data' => new PartnerRequestResource($result),
        ]);
    }
}
