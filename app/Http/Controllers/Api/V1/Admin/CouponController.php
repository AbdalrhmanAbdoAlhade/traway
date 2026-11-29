<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\CouponResource;
use App\Models\Coupon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

class CouponController extends Controller
{
    private const SERVICES = ['flight', 'hotel', 'tour', 'esim', 'visa'];

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Coupon::class);

        $validated = $request->validate([
            'q' => ['sometimes', 'string', 'max:100'],
            'active' => ['sometimes', 'boolean'],
            'service_scope' => ['sometimes', Rule::in(self::SERVICES)],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $query = Coupon::query()
            ->whereNull('organization_id')
            ->withCount('redemptions')
            ->when(! empty($validated['q']), fn ($q) => $q->where('code', 'like', '%'.strtoupper(trim($validated['q'])).'%'))
            ->when(array_key_exists('active', $validated), fn ($q) => $q->where('is_active', (bool) $validated['active']))
            ->when(! empty($validated['service_scope']), fn ($q) => $q->where('service_scope', $validated['service_scope']))
            ->latest('id');

        return CouponResource::collection(
            $query->paginate($validated['per_page'] ?? 20)
        );
    }

    public function show(Coupon $coupon): CouponResource
    {
        $this->authorize('view', $coupon);

        abort_unless($coupon->organization_id === null, 404);

        return new CouponResource($coupon->loadCount('redemptions'));
    }

    public function store(Request $request): JsonResponse
    {
        $this->authorize('create', Coupon::class);

        $validated = $this->validateCoupon($request);

        $coupon = Coupon::create([
            ...$validated,
            'organization_id' => null,
            'created_by' => $request->user()->getKey(),
        ]);

        return (new CouponResource($coupon))->response()->setStatusCode(201);
    }

    public function update(Request $request, Coupon $coupon): CouponResource
    {
        $this->authorize('update', $coupon);

        abort_unless($coupon->organization_id === null, 404);

        $validated = $this->validateCoupon($request, $coupon);

        $coupon->fill($validated)->save();

        return new CouponResource($coupon->refresh());
    }

    public function deactivate(Request $request, Coupon $coupon): CouponResource
    {
        $this->authorize('update', $coupon);

        abort_unless($coupon->organization_id === null, 404);

        $coupon->forceFill(['is_active' => false])->save();

        return new CouponResource($coupon->refresh());
    }

    /**
     * @return array<string, mixed>
     */
    private function validateCoupon(Request $request, ?Coupon $coupon = null): array
    {
        $required = $coupon === null ? 'required' : 'sometimes';

        $validated = $request->validate([
            'code' => [
                $required,
                'string',
                'max:50',
                'regex:/^[A-Za-z0-9_-]+$/',
                Rule::unique('coupons', 'code')
                    ->where(fn ($query) => $query->whereNull('organization_id'))
                    ->ignore($coupon?->getKey()),
            ],
            'campaign_name' => ['sometimes', 'nullable', 'string', 'max:255'],
            'service_scope' => ['sometimes', 'nullable', Rule::in(self::SERVICES)],
            'discount_type' => [$required, Rule::in([Coupon::TYPE_PERCENTAGE, Coupon::TYPE_FIXED])],
            'discount_value' => [$required, 'integer', 'min:1'],
            'starts_at' => ['sometimes', 'nullable', 'date'],
            'ends_at' => ['sometimes', 'nullable', 'date', 'after:starts_at'],
            'max_usage' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'max_uses_per_customer' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $type = $validated['discount_type'] ?? $coupon?->discount_type;

        if ($type === Coupon::TYPE_PERCENTAGE && (int) ($validated['discount_value'] ?? $coupon?->discount_value) > 10000) {
            abort(422, 'A percentage discount cannot exceed 10000 basis points (100%).');
        }

        return $validated;
    }
}
