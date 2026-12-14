<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\PartnerRequest\StorePartnerRequestRequest;
use App\Http\Resources\PartnerRequestResource;
use App\Services\PartnerRequestService;
use Illuminate\Http\JsonResponse;
use App\Support\MediaUrl;

class PartnerRequestController extends Controller
{
    public function __construct(private readonly PartnerRequestService $partnerRequestService)
    {
    }

    public function show(PartnerRequest $partnerRequest): JsonResponse
    {
        $partnerRequest->load(['documents', 'partner']);

        $data = (new PartnerRequestResource($partnerRequest))->resolve();

        $data['partner_id'] = $partnerRequest->partner_id;
        $data['documents'] = $partnerRequest->documents->map(fn ($d) => [
            'id'            => $d->id,
            'type'          => $d->type,
            'type_label'    => \App\Services\Admin\AdminPartnerService::documentLabel($d->type),
            'original_name' => $d->original_name,
            'file_url'      => \App\Support\MediaUrl::public($d->file_path),
            'created_at'    => $d->created_at?->toIso8601String(),
        ])->values()->all();

        return response()->json(['data' => $data]);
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
