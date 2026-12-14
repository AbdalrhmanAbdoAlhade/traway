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
      /** قائمة دول التأشيرات (فلتر اختياري: region=gulf|schengen|asia) */
    public function countries(Request $request): JsonResponse
    {
        $request->validate([
            'region' => ['nullable', 'in:gulf,schengen,asia'],
        ]);

        return response()->json([
            'data' => $this->service->countries($request->input('region')),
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
    /**
     * رفع مستند لطلب تأشيرة.
     *
     * العميل يقدر يبعت إحدى الطريقتين:
     *  - file: ملف جديد (PDF/JPG/PNG/WebP, max 5MB)
     *  - customer_document_id: ID لمستند محفوظ مسبقاً في مكتبة العميل
     *
     * لازم تبعت واحدة منهم على الأقل. لو بعتت الاثنين معاً، file بتاخد الأولوية.
     */
    public function uploadDocument(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'type'                  => ['required', 'string', 'max:40'],
            'file'                  => ['nullable', 'file', 'max:5120', 'mimes:pdf,jpg,jpeg,png,webp'],
            'customer_document_id'  => ['nullable', 'integer', 'exists:customer_documents,id'],
        ]);

        // لازم على الأقل واحدة من file أو customer_document_id
        if (! $request->hasFile('file') && ! $request->filled('customer_document_id')) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'file' => [__('messages.visa_document_required')],
            ]);
        }

        $file = $request->file('file');

        $document = $this->service->uploadDocument(
            $request->user('customer'),
            $id,
            $request->input('type'),
            $file ? file_get_contents($file->getRealPath()) : null,
            $file?->getClientOriginalName(),
            $file ? (int) $file->getSize() : null,
            $request->filled('customer_document_id')
                ? (int) $request->input('customer_document_id')
                : null,
        );

        return response()->json([
            'message' => __('messages.document_uploaded'),
            'data'    => [
                'id'                    => $document->id,
                'type'                  => $document->type,
                'customer_document_id'  => $document->customer_document_id,
                'file_url'              => \App\Support\MediaUrl::public($document->file_path),
                'original_name'         => $document->original_name,
                'size_bytes'            => (int) $document->size_bytes,
                'status'                => $document->status->value,
            ],
        ], 201);
    }
      /** حذف مستند مرفوع (قبل التقديم فقط) */
    public function deleteDocument(Request $request, int $id, int $documentId): JsonResponse
    {
        $this->service->deleteDocument($request->user('customer'), $id, $documentId);

        return response()->json([
            'message' => __('messages.document_deleted'),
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

        /** إلغاء طلب تأشيرة */
    public function cancelRequest(Request $request, int $id): JsonResponse
    {
        $visaRequest = $this->service->cancelRequest($request->user('customer'), $id);

        return response()->json([
            'message' => __('messages.visa_request_cancelled'),
            'data'    => $this->service->formatRequestListItem($visaRequest),
        ]);
    }
  
    /** قائمة طلباتي */
    public function myRequests(Request $request): JsonResponse
    {
        $request->validate([
            'status'   => ['nullable', 'in:new,incomplete,ready_for_submission,submitted,approved,rejected,cancelled'],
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