<?php

namespace App\Http\Controllers\Api\V1\Company;

use App\Http\Controllers\Controller;
use App\Http\Requests\Visa\StoreVisaOfferingRequest;
use App\Http\Requests\Visa\UpdateVisaOfferingRequest;
use App\Models\VisaOffering;
use App\Services\Company\VisaOfferingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * عروض التأشيرات للشركة: كل شركة تحدد سعرها ومستنداتها لكل نوع تأشيرة.
 */
class CompanyVisaOfferingController extends Controller
{
    public function __construct(private readonly VisaOfferingService $service)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $data = $this->service->list($request->user()->partner_id);

        return response()->json(['total' => count($data), 'data' => $data]);
    }

    public function show(Request $request, VisaOffering $offering): JsonResponse
    {
        $this->ensureOwned($request, $offering);

        return response()->json([
            'data' => $this->service->format($offering->load(['type.country:id,code,name,name_ar,name_en', 'documents'])),
        ]);
    }

    public function store(StoreVisaOfferingRequest $request): JsonResponse
    {
        $offering = $this->service->create($request->user()->partner_id, $request->validated());

        return response()->json([
            'message' => __('messages.visa_offering_created'),
            'data' => $this->service->format($offering),
        ], 201);
    }

    public function update(UpdateVisaOfferingRequest $request, VisaOffering $offering): JsonResponse
    {
        $this->ensureOwned($request, $offering);

        return response()->json([
            'message' => __('messages.visa_offering_updated'),
            'data' => $this->service->format($this->service->update($offering, $request->validated())),
        ]);
    }

    public function destroy(Request $request, VisaOffering $offering): JsonResponse
    {
        $this->ensureOwned($request, $offering);

        $requestsCount = $offering->requests()->count();

        if ($requestsCount > 0) {
            return response()->json([
                'message' => __('messages.visa_offering_has_requests'),
                'code' => 'visa_offering_has_requests',
                'requests_count' => $requestsCount,
                'suggestion' => 'deactivate',
            ], 422);
        }

        $this->service->delete($offering);

        return response()->json(['message' => __('messages.visa_offering_deleted')]);
    }

    private function ensureOwned(Request $request, VisaOffering $offering): void
    {
        abort_unless($offering->partner_id === $request->user()->partner_id, 404);
    }
}