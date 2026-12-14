<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreFeaturedPackageRequest;
use App\Http\Requests\Admin\StorePromoCodeRequest;
use App\Http\Requests\Admin\StorePromotionRequest;
use App\Models\FeaturedPackage;
use App\Models\PromoCode;
use App\Models\Promotion;
use App\Services\Admin\AdminOfferService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminOfferController extends Controller
{
    public function __construct(
        private readonly AdminOfferService $offerService
    ) {
    }

    /** الكروت + قائمة العروض + أكواد الخصم */
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'service' => ['nullable', 'string'],
            'active' => ['nullable', 'in:true,false'],
            'per_page' => ['nullable', 'integer', 'min:5', 'max:100'],
            'promotable_type' => ['nullable', 'in:trip,hotel,package,esim'],
            'promotable_id' => ['nullable', 'integer', 'min:1'],
        ]);

        return response()->json([
            'stats' => $this->offerService->stats(),
            'promotions' => $this->offerService->promotions(
                $request->only(['q', 'service', 'active', 'per_page', 'promotable_type', 'promotable_id'])
            ),
            'promo_codes' => $this->offerService->promoCodes($request->only(['q', 'active', 'per_page'])),
        ]);
    }

    // -------- العروض --------

    public function storePromotion(StorePromotionRequest $request): JsonResponse
    {
        $promotion = $this->offerService->createPromotion($request->validated());

        return response()->json([
            'message' => __('messages.promotion_created'),
            'data' => $promotion,
        ], 201);
    }

    public function updatePromotion(Request $request, Promotion $promotion): JsonResponse
    {
        $data = $request->validate([
            'title' => ['sometimes', 'string', 'max:200'],
            'service' => ['sometimes', 'string'],
            'destination' => ['nullable', 'string', 'max:100'],
            'discount_percent' => ['sometimes', 'integer', 'min:1', 'max:90'],
            'image_path' => ['nullable', 'string', 'max:255'],
            'is_featured' => ['boolean'],
            'is_active' => ['boolean'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],

            // مصفوفة كيانات (ممكن فاضية = عرض عام)
            'promotables' => ['nullable', 'array'],
            'promotables.*.type' => ['required_with:promotables', 'in:trip,hotel,package,esim'],
            'promotables.*.id' => ['required_with:promotables', 'integer', 'min:1'],
        ]);

        return response()->json([
            'message' => __('messages.promotion_updated'),
            'data' => $this->offerService->updatePromotion($promotion, $data),
        ]);
    }

    public function deletePromotion(Promotion $promotion): JsonResponse
    {
        $this->offerService->deletePromotion($promotion);

        return response()->json(['message' => __('messages.promotion_deleted')]);
    }

    // -------- أكواد الخصم --------

    public function storePromoCode(StorePromoCodeRequest $request): JsonResponse
    {
        return response()->json([
            'message' => __('messages.promo_code_created'),
            'data' => $this->offerService->createPromoCode($request->validated()),
        ], 201);
    }

    public function updatePromoCode(Request $request, PromoCode $promoCode): JsonResponse
    {
        $data = $request->validate([
            'discount_percent' => ['sometimes', 'integer', 'min:1', 'max:90'],
            'scope' => ['sometimes', 'string'],
            'applies_to' => ['nullable', 'string'],
            'max_uses' => ['nullable', 'integer', 'min:1'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'is_active' => ['boolean'],
        ]);

        return response()->json([
            'message' => __('messages.promo_code_updated'),
            'data' => $this->offerService->updatePromoCode($promoCode, $data),
        ]);
    }

    public function deletePromoCode(PromoCode $promoCode): JsonResponse
    {
        $this->offerService->deletePromoCode($promoCode);

        return response()->json(['message' => __('messages.promo_code_deleted')]);
    }

    // -------- الباقات المميزة --------

    public function packages(Request $request): JsonResponse
    {
        $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'active' => ['nullable', 'in:true,false'],
            'per_page' => ['nullable', 'integer', 'min:5', 'max:100'],
        ]);

        return response()->json([
            'data' => $this->offerService->packages($request->only(['q', 'active', 'per_page'])),
        ]);
    }

    public function storePackage(StoreFeaturedPackageRequest $request): JsonResponse
    {
        return response()->json([
            'message' => __('messages.package_created'),
            'data' => $this->offerService->createPackage($request->validated()),
        ], 201);
    }

    public function updatePackage(Request $request, FeaturedPackage $package): JsonResponse
    {
        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:150'],
            'destination' => ['sometimes', 'string', 'max:100'],
            'nights' => ['sometimes', 'integer', 'min:1', 'max:30'],
            'price' => ['sometimes', 'numeric', 'min:0'],
            'currency' => ['nullable', 'string', 'size:3'],
            'image_path' => ['nullable', 'string', 'max:255'],
            'includes' => ['nullable', 'array'],
            'includes.*' => ['string', 'max:100'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['boolean'],
        ]);

        return response()->json([
            'message' => __('messages.package_updated'),
            'data' => $this->offerService->updatePackage($package, $data),
        ]);
    }

    public function deletePackage(FeaturedPackage $package): JsonResponse
    {
        $this->offerService->deletePackage($package);

        return response()->json(['message' => __('messages.package_deleted')]);
    }
}
