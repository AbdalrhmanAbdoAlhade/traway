<?php

namespace App\Http\Controllers\Api\V1\Company;

use App\Http\Controllers\Controller;
use App\Http\Requests\Visa\ReviewVisaDocumentRequest;
use App\Http\Resources\VisaDocumentResource;
use App\Http\Resources\VisaRequestResource;
use App\Models\VisaDocument;
use App\Services\VisaRequestService;
use Illuminate\Http\JsonResponse;

class VisaDocumentController extends Controller
{
    public function __construct(private readonly VisaRequestService $visaService)
    {
    }

    public function review(ReviewVisaDocumentRequest $request, VisaDocument $document): JsonResponse
    {
        $document = $this->visaService->reviewDocument(
            $request->user(), $document, $request->validated('decision'), $request->validated('reason')
        );

        return response()->json([
            'message' => __('messages.document_reviewed'),
            'data' => new VisaDocumentResource($document),
            'request' => new VisaRequestResource($document->request->fresh()->load('documents')),
        ]);
    }
}
