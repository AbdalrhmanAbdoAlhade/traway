<?php

namespace App\Http\Controllers\Api\V1\Company;

use App\Http\Controllers\Controller;
use App\Http\Requests\Visa\StoreVisaRequestRequest;
use App\Http\Resources\VisaRequestResource;
use App\Models\VisaRequest;
use App\Services\VisaRequestService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class VisaRequestController extends Controller
{
    public function __construct(private readonly VisaRequestService $visaService)
    {
    }

 public function index(Request $request): JsonResponse
{
    return VisaRequestResource::collection(
        $this->visaService->list(
            $request->user(),
            $request->only(['status', 'country', 'q', 'per_page'])
        )
    )->additional([
        'supported_countries' => VisaRequest::supportedCountriesLocalized(),
    ])->response();
}

    public function store(StoreVisaRequestRequest $request): JsonResponse
    {
        return response()->json([
            'message' => __('messages.visa_request_created'),
            'data' => new VisaRequestResource($this->visaService->create($request->user(), $request->validated())),
        ], 201);
    }

    public function show(Request $request, VisaRequest $visaRequest): JsonResponse
    {
        abort_unless($visaRequest->partner_id === $request->user()->partner_id, 404);

        return new VisaRequestResource($visaRequest->load('documents'));
    }

    public function uploadDocument(Request $request, VisaRequest $visaRequest, string $type): JsonResponse
    {
        $request->validate(['file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:8192']]);

        $document = $this->visaService->uploadDocument($request->user(), $visaRequest, $type, $request->file('file'));

        return response()->json(['message' => __('messages.document_uploaded'), 'data' => \App\Http\Resources\VisaDocumentResource::make($document)], 201);
    }

    public function submit(Request $request, VisaRequest $visaRequest): JsonResponse
    {
        return response()->json([
            'message' => __('messages.visa_request_submitted'),
            'data' => new VisaRequestResource($this->visaService->submit($request->user(), $visaRequest)),
        ]);
    }
}
