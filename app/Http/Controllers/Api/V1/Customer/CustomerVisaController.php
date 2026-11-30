<?php

namespace App\Http\Controllers\Api\V1\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\StoreVisaRequestRequest;
use App\Services\Customer\CustomerVisaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CustomerVisaController extends Controller
{
    public function __construct(private readonly CustomerVisaService $service)
    {
    }

    // ===== تصفّح الكتالوج (عام) =====

    /** قائمة دول التأشيرات */
    public function countries(): JsonResponse
    {
        return response()->json([
            'data' => $this->service->countries(),
        ]);
    }

    /** أنواع التأشيرة لدولة معيّنة */
    public function typesByCountry(int $countryId): JsonResponse
    {
        return response()->json([
            'data' => $this->service->typesByCountry($countryId),
        ]);
    }

    /** تفاصيل نوع تأشيرة + المستندات المطلوبة */
    public function showType(int $id): JsonResponse
    {
        return response()->json([
            'data' => $this->service->showType($id),
        ]);
    }

    // ===== تقديم الطلبات (محمي) =====

    /** إنشاء طلب تأشيرة (Draft) */
    public function storeRequest(StoreVisaRequestRequest $request): JsonResponse
    {
        $visaRequest = $this->service->createRequest($request->user('customer'), $request->validated());

        return response()->json([
            'message' => __('messages.visa_request_created'),
            'data'    => $this->service->formatRequestListItem($visaRequest),
        ], 201);
    }

    /** رفع مستند لطلب */
    public function uploadDocument(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'type' => ['required', 'string', 'in:passport,personal_photo,bank_statement,flight,hotel'],
            'file' => ['required', 'file', 'max:5120', 'mimes:pdf,jpg,jpeg,png,webp'],
        ]);

        $file = $request->file('file');
        $content = file_get_contents($file->getRealPath());

        $document = $this->service->uploadDocument(
            $request->user('customer'),
            $id,
            $request->input('type'),
            $content,
            $file->getClientOriginalName(),
            (int) $file->getSize()
        );

        return response()->json([
            'message' => __('messages.document_uploaded'),
            'data'    => [
                'id'            => $document->id,
                'type'          => $document->type,
                'file_url'      => $document->file_path ? asset('storage/' . $document->file_path) : null,
                'original_name' => $document->original_name,
                'size_bytes'    => (int) $document->size_bytes,
                'status'        => $document->status->value,
            ],
        ]);
    }

    /** تقديم الطلب بعد رفع كل المستندات */
    public function submitRequest(Request $request, int $id): JsonResponse
    {
        $visaRequest = $this->service->submitRequest($request->user('customer'), $id);

        return response()->json([
            'message' => __('messages.visa_request_submitted'),
            'data'    => $this->service->formatRequestListItem($visaRequest),
        ]);
    }

    /** قائمة طلباتي */
    public function myRequests(Request $request): JsonResponse
    {
        $request->validate([
            'status'   => ['nullable', 'in:new,incomplete,ready_for_submission,submitted,approved,rejected'],
            'country'  => ['nullable', 'string', 'size:2'],
            'per_page' => ['nullable', 'integer', 'min:5', 'max:50'],
        ]);

        return response()->json([
            'data' => $this->service->myRequests($request->user('customer'), $request->only(['status', 'country', 'per_page'])),
        ]);
    }

    /** تفاصيل طلبي + المستندات */
    public function showRequest(Request $request, int $id): JsonResponse
    {
        $visaRequest = $this->service->showRequest($request->user('customer'), $id);

        return response()->json([
            'data' => $this->service->formatRequestDetail($visaRequest),
        ]);
    }
}
