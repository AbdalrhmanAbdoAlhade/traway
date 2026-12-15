<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreVisaTypeRequest;
use App\Http\Resources\Admin\VisaCountryResource;
use App\Models\VisaCountry;
use App\Models\VisaType;
use App\Models\VisaTypeDocument;
use App\Services\Admin\VisaCatalogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class VisaCatalogController extends Controller
{
    public function __construct(private readonly VisaCatalogService $catalog)
    {
    }

    public function countries(): JsonResponse
    {
        return response()->json(['total' => VisaCountry::count(), 'data' => $this->catalog->countries()]);
    }

    public function storeCountry(Request $request): JsonResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'size:2', 'unique:visa_countries,code'],
            'name' => ['required_without_all:name_ar,name_en', 'nullable', 'string', 'max:100'],
            'name_ar' => ['required_without_all:name,name_en', 'nullable', 'string', 'max:100'],
            'name_en' => ['nullable', 'string', 'max:100'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'responsible_partner_id' => ['nullable', 'exists:partners,id'],
        ]);

        if ($request->hasFile('image')) {
            $data['image_path'] = $request->file('image')->store('visa-countries', 'public');
        }
        unset($data['image']);
        $data = VisaCountry::normalizeBilingualData($data);

        return response()->json([
            'message' => __('messages.country_added'),
            'data' => new VisaCountryResource($this->catalog->addCountry($data)),
        ], 201);
    }

    public function updateCountry(Request $request, VisaCountry $country): JsonResponse
    {
        $data = $request->validate([
            'name' => ['sometimes', 'nullable', 'string', 'max:100'],
            'name_ar' => ['sometimes', 'nullable', 'string', 'max:100'],
            'name_en' => ['sometimes', 'nullable', 'string', 'max:100'],
            'code' => ['sometimes', 'nullable', 'in:gulf,schengen,asia'],
            'is_active' => ['sometimes', 'boolean'],
            'image' => ['sometimes', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'remove_image' => ['sometimes', 'boolean'],
        ]);

        $image = $request->file('image');
        $removeImage = (bool) ($data['remove_image'] ?? false);
        unset($data['image'], $data['remove_image']);
        $data = VisaCountry::normalizeBilingualData($data);

        return response()->json([
            'message' => 'تم تحديث الدولة بنجاح.',
            'data' => new VisaCountryResource($this->catalog->updateCountry($country, $data, $image, $removeImage)),
        ]);
    }

    /**
     * حذف دولة من الكتالوج.
     * - لو أي نوع تأشيرة فيها عليه طلبات: 422 (الأفضل إيقافها is_active=false).
     * - غير كده: يحذفها مع أنواعها ومستنداتها وصورتها.
     */
    public function destroyCountry(VisaCountry $country): JsonResponse
    {
        $requestsCount = (int) $country->types()->withCount('requests')->get()->sum('requests_count');

        if ($requestsCount > 0) {
            return response()->json([
                'message'        => 'لا يمكن حذف الدولة لوجود طلبات تأشيرة مرتبطة بها، يمكنك إيقافها بدلاً من الحذف.',
                'code'           => 'visa_country_has_requests',
                'requests_count' => $requestsCount,
                'suggestion'     => 'deactivate',
            ], 422);
        }

        $this->catalog->deleteCountry($country);

        return response()->json(['message' => 'تم حذف الدولة بنجاح.']);
    }

    public function types(VisaCountry $country): JsonResponse
    {
        return response()->json([
            'country' => new VisaCountryResource($country),
            'types' => $this->catalog->typesFor($country),
        ]);
    }

    public function storeType(StoreVisaTypeRequest $request, VisaCountry $country): JsonResponse
    {
        return response()->json(['message' => __('messages.visa_type_added'), 'data' => $this->catalog->addType($country, $request->validated())], 201);
    }

    public function updateType(Request $request, VisaType $type): JsonResponse
    {
        $data = $request->validate([
            'name' => ['sometimes', 'nullable', 'string', 'max:100'],
            'name_ar' => ['sometimes', 'nullable', 'string', 'max:100'],
            'name_en' => ['sometimes', 'nullable', 'string', 'max:100'],
            'price' => ['sometimes', 'numeric', 'min:1'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        return response()->json([
            'message' => __('messages.visa_type_updated'),
            'data' => $this->catalog->updateType($type, VisaType::normalizeBilingualData($data)),
        ]);
    }

    /**
     * حذف نوع تأشيرة.
     * - لو عليه طلبات: 422 (الأفضل إيقافه is_active=false بدل الحذف).
     * - غير كده: يحذفه مع مستنداته المطلوبة.
     */
    public function destroyType(VisaType $type): JsonResponse
    {
        $requestsCount = $type->requests()->count();

        if ($requestsCount > 0) {
            return response()->json([
                'message'        => __('messages.visa_type_has_requests'),
                'code'           => 'visa_type_has_requests',
                'requests_count' => $requestsCount,
                'suggestion'     => 'deactivate',
            ], 422);
        }

        DB::transaction(function () use ($type) {
            $type->documents()->delete();
            $type->delete();
        });

        return response()->json(['message' => __('messages.visa_type_deleted')]);
    }

    public function setResponsiblePartner(Request $request, VisaCountry $country): JsonResponse
    {
        $data = $request->validate(['partner_id' => ['required', 'exists:partners,id']]);

        return response()->json(['message' => __('messages.responsible_partner_changed'), 'data' => new VisaCountryResource($this->catalog->setResponsiblePartner($country, $data['partner_id']))]);
    }

    public function storeDocument(Request $request, VisaType $type): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required_without_all:name_ar,name_en', 'nullable', 'string', 'max:100'],
            'name_ar' => ['required_without_all:name,name_en', 'nullable', 'string', 'max:100'],
            'name_en' => ['nullable', 'string', 'max:100'],
            'format' => ['required', 'in:PDF,JPG,PDF / JPG'],
            'is_required' => ['sometimes', 'boolean'],
        ]);

        $data = VisaTypeDocument::normalizeBilingualData($data);

        return response()->json(['message' => __('messages.document_added'), 'data' => $this->catalog->addDocument($type, $data)], 201);
    }

    public function toggleDocument(Request $request, VisaTypeDocument $document): JsonResponse
    {
        $data = $request->validate([
            'is_required' => ['sometimes', 'boolean'],
        ]);

        return response()->json([
            'data' => $this->catalog->toggleDocument($document, $data['is_required'] ?? null),
        ]);
    }

    public function reorderDocuments(Request $request, VisaType $type): JsonResponse
    {
        $data = $request->validate(['ids' => ['required', 'array'], 'ids.*' => ['required', 'integer']]);
        $this->catalog->reorderDocuments($type, $data['ids']);

        return response()->json(['message' => __('messages.documents_reordered')]);
    }

    public function destroyDocument(VisaTypeDocument $document): JsonResponse
    {
        $this->catalog->deleteDocument($document);

        return response()->json(['message' => __('messages.document_removed')]);
    }
}