<?php

namespace App\Http\Controllers\Api\V1\Customer;

use App\Http\Controllers\Controller;
use App\Services\Customer\CustomerDocumentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * إدارة المستندات المحفوظة للعميل:
 *  - رفع صورة الجواز
 *  - رفع الصورة الشخصية
 *  - أي مستند تاني
 *
 * الـ endpoints دي محمية بـ auth:customer + customer.active.
 */
class CustomerDocumentController extends Controller
{
    public function __construct(private readonly CustomerDocumentService $service)
    {
    }

    /** قائمة المستندات (فلترة بالنوع) */
    public function index(Request $request): JsonResponse
    {
        $data = $request->validate([
            'type'     => ['nullable', 'in:passport_photo,personal_photo,national_id,other'],
            'per_page' => ['nullable', 'integer', 'min:5', 'max:50'],
        ]);

        return response()->json([
            'data' => $this->service->list(
                $request->user('customer'),
                $data['type'] ?? null,
                $data['per_page'] ?? 20
            ),
        ]);
    }

    /** رفع مستند (multipart) */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'file'       => ['required', 'file', 'max:5120'], // 5MB
            'type'       => ['required', 'in:passport_photo,personal_photo,national_id,other'],
            'title'      => ['nullable', 'string', 'max:100'],
            'notes'      => ['nullable', 'string', 'max:500'],
            'expires_at' => ['nullable', 'date'],
        ]);

        $doc = $this->service->store(
            $request->user('customer'),
            $request->file('file'),
            $data
        );

        return response()->json([
            'message' => __('messages.document_uploaded'),
            'data'    => $this->service->format($doc),
        ], 201);
    }

    /** تفاصيل مستند */
    public function show(Request $request, int $id): JsonResponse
    {
        $doc = $this->service->show($request->user('customer'), $id);

        return response()->json([
            'data' => $this->service->format($doc),
        ]);
    }

    /** URL موقّت لتنزيل/عرض المستند (صالح لمدة ساعة) */
    public function download(Request $request, int $id): JsonResponse
    {
        $doc = $this->service->show($request->user('customer'), $id);

        return response()->json([
            'data' => [
                'url'       => $this->service->temporaryUrl($doc),
                'expires_in' => 3600,
            ],
        ]);
    }

    /** حذف مستند */
    public function destroy(Request $request, int $id): JsonResponse
    {
        $this->service->destroy($request->user('customer'), $id);

        return response()->json([
            'message' => __('messages.document_removed'),
        ]);
    }
}
