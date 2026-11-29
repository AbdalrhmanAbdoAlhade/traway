<?php

namespace App\Http\Controllers\Api\V1\Customer;

use App\Http\Controllers\Controller;
use App\Models\PaymentMethod;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PaymentMethodController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $methods = $request->user()->paymentMethods()->orderByDesc('is_default')->latest('id')->get();

        return response()->json(['data' => $methods->map(fn (PaymentMethod $method) => $this->present($method))]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'provider' => ['required', 'string', 'max:30'],
            'provider_token' => ['required', 'string', 'max:255'],
            'brand' => ['nullable', 'string', 'max:30'],
            'last4' => ['required', 'string', 'size:4'],
            'exp_month' => ['required', 'integer', 'min:1', 'max:12'],
            'exp_year' => ['required', 'integer', 'min:'.now()->year, 'max:'.(now()->year + 30)],
            'is_default' => ['sometimes', 'boolean'],
        ]);

        $method = DB::transaction(function () use ($request, $validated) {
            $makeDefault = (bool) ($validated['is_default'] ?? $request->user()->paymentMethods()->count() === 0);

            if ($makeDefault) {
                $request->user()->paymentMethods()->update(['is_default' => false, 'default_owner_key' => null]);
            }

            return $request->user()->paymentMethods()->create([
                'provider' => $validated['provider'],
                'provider_token' => $validated['provider_token'],
                'brand' => $validated['brand'] ?? null,
                'last4' => $validated['last4'],
                'exp_month' => $validated['exp_month'],
                'exp_year' => $validated['exp_year'],
                'is_default' => $makeDefault,
            ]);
        });

        return response()->json(['data' => $this->present($method)], 201);
    }

    public function makeDefault(Request $request, PaymentMethod $paymentMethod): JsonResponse
    {
        $this->authorizeOwner($request, $paymentMethod);

        DB::transaction(function () use ($request, $paymentMethod) {
            $request->user()->paymentMethods()->update(['is_default' => false, 'default_owner_key' => null]);
            $paymentMethod->forceFill(['is_default' => true])->save();
        });

        return response()->json(['data' => $this->present($paymentMethod->refresh())]);
    }

    public function destroy(Request $request, PaymentMethod $paymentMethod): JsonResponse
    {
        $this->authorizeOwner($request, $paymentMethod);

        $paymentMethod->delete();

        return response()->json(['message' => 'Payment method removed.']);
    }

    private function authorizeOwner(Request $request, PaymentMethod $method): void
    {
        abort_unless((int) $method->user_id === (int) $request->user()->getKey(), 404);
    }

    /**
     * @return array<string, mixed>
     */
    private function present(PaymentMethod $method): array
    {
        return [
            'id' => $method->id,
            'provider' => $method->provider,
            'brand' => $method->brand,
            'last4' => $method->last4,
            'exp_month' => $method->exp_month,
            'exp_year' => $method->exp_year,
            'is_default' => $method->is_default,
        ];
    }
}
