<?php

namespace App\Http\Controllers\Api\V1\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\StoreCustomerTravelerRequest;
use App\Http\Requests\Customer\UpdateCustomerTravelerRequest;
use App\Services\Customer\CustomerTravelerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CustomerTravelerController extends Controller
{
    public function __construct(private readonly CustomerTravelerService $service)
    {
    }

    /** قائمة المسافرين */
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'q'            => ['nullable', 'string', 'max:100'],
            'relationship' => ['nullable', 'string', 'in:self,spouse,child,parent,sibling,relative,friend,other'],
            'id_type'      => ['nullable', 'string', 'in:national_id,passport,iqama'],
            'per_page'     => ['nullable', 'integer', 'min:5', 'max:50'],
        ]);

        $rows = $this->service->list(
            $request->user('customer'),
            $request->only(['q', 'relationship', 'id_type', 'per_page'])
        );

        return response()->json(['data' => $rows]);
    }

    /** تفاصيل مسافر */
    public function show(Request $request, int $id): JsonResponse
    {
        $traveler = $this->service->show($request->user('customer'), $id);

        return response()->json([
            'data' => $this->service->format($traveler),
        ]);
    }

    /** إضافة مسافر */
    public function store(StoreCustomerTravelerRequest $request): JsonResponse
    {
        $traveler = $this->service->create(
            $request->user('customer'),
            $request->validated()
        );

        return response()->json([
            'message' => __('messages.traveler_created'),
            'data'    => $this->service->format($traveler),
        ], 201);
    }

    /** تحديث مسافر */
    public function update(UpdateCustomerTravelerRequest $request, int $id): JsonResponse
    {
        $traveler = $this->service->update(
            $request->user('customer'),
            $id,
            $request->validated()
        );

        return response()->json([
            'message' => __('messages.traveler_updated'),
            'data'    => $this->service->format($traveler),
        ]);
    }

    /** حذف مسافر */
    public function destroy(Request $request, int $id): JsonResponse
    {
        $this->service->delete($request->user('customer'), $id);

        return response()->json([
            'message' => __('messages.traveler_deleted'),
        ]);
    }

    /** رفع صورة مسافر */
    public function uploadPhoto(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'photo' => ['required', 'image', 'max:2048'],
        ]);

        $file = $request->file('photo');
        $ext  = $file->getClientOriginalExtension() ?: 'jpg';
        $content = file_get_contents($file->getRealPath());

        $traveler = $this->service->uploadPhoto(
            $request->user('customer'),
            $id,
            $content,
            $ext
        );

        return response()->json([
            'message' => __('messages.traveler_photo_uploaded'),
            'data'    => $this->service->format($traveler),
        ]);
    }

    /** المسافرون الذين تنتهي جوازاتهم خلال 6 شهور */
    public function expiringPassports(Request $request): JsonResponse
    {
        $rows = $this->service->expiringPassports($request->user('customer'));

        return response()->json(['data' => $rows]);
    }
}
