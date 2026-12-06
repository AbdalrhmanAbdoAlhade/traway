<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\PartnerRequest\StorePartnerRequestRequest;
use App\Http\Resources\PartnerRequestResource;
use App\Services\PartnerRequestService;
use Illuminate\Http\JsonResponse;

class PartnerRequestController extends Controller
{
    public function __construct(private readonly PartnerRequestService $partnerRequestService)
    {
    }

 public function store(StorePartnerRequestRequest $request): JsonResponse
{
    $partnerRequest = $this->partnerRequestService->submit(
        $request->safe()->except(['documents', 'cover_image']),
        $request->file('documents', []),
        $request->file('cover_image')
    );

    return response()->json([
        'message' => __('messages.partner_request_received'),
        'detail' => __('messages.partner_request_received_detail'),
        'data' => new PartnerRequestResource($partnerRequest),
    ], 201);
}
}
