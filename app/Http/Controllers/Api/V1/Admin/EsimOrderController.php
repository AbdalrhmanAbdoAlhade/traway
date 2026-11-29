<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Exceptions\BusinessRuleException;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\EsimOrder;
use App\Services\Support\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * eSIM fulfilment desk. The provider has not issued anything until an operator
 * records the provider's own order id and activation payload; nothing is
 * generated or guessed here.
 */
class EsimOrderController extends Controller
{
    public function __construct(
        private readonly NotificationService $notifications) {}

    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['sometimes', Rule::in([
                EsimOrder::STATUS_PENDING,
                EsimOrder::STATUS_ISSUED,
                EsimOrder::STATUS_ACTIVATED,
                EsimOrder::STATUS_EXPIRED,
            ])],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $query = EsimOrder::query()
            ->with([
                'package:id,name,country_code,data_mb,validity_days,sale_price_cents',
                'booking:id,reference,status,user_id,organization_id',
                'booking.user:id,name,email',
            ])
            ->latest('id');

        if (! empty($validated['status'])) {
            $query->where('status', $validated['status']);
        }

        return response()->json($query->paginate($validated['per_page'] ?? 20));
    }

    public function show(EsimOrder $order): JsonResponse
    {
        $order->load([
            'package',
            'booking:id,reference,status,user_id,organization_id,total_cents,currency',
            'booking.user:id,name,email',
        ]);

        return response()->json(['data' => [
            'id' => $order->id,
            'status' => $order->status,
            'provider_order_id' => $order->provider_order_id,
            'has_activation_payload' => $order->activation_payload !== null,
            'activated_at' => $order->activated_at?->toISOString(),
            'package' => $order->package,
            'booking' => $order->booking,
            'created_at' => $order->created_at?->toISOString(),
        ]]);
    }

    /**
     * Record the provider's issued eSIM. The order must be paid first.
     */
    public function issue(Request $request, EsimOrder $order): JsonResponse
    {
        $validated = $request->validate([
            'provider_order_id' => ['required', 'string', 'max:100'],
            'activation_payload' => ['required', 'string', 'max:5000'],
        ]);

        if ($order->status !== EsimOrder::STATUS_PENDING) {
            throw new BusinessRuleException('Only a pending eSIM order can be issued.');
        }

        if ($order->booking === null || ! in_array($order->booking->status, [
            Booking::STATUS_CONFIRMED,
            Booking::STATUS_COMPLETED,
        ], true)) {
            throw new BusinessRuleException('The booking must be paid and confirmed before the eSIM is issued.');
        }

        $order->forceFill([
            'provider_order_id' => $validated['provider_order_id'],
            'activation_payload' => $validated['activation_payload'],
            'status' => EsimOrder::STATUS_ISSUED,
        ])->save();

        if ($order->booking->user !== null) {
            $this->notifications->send(
                $order->booking->user,
                'esim.issued',
                'Your eSIM is ready',
                'Your eSIM for booking '.$order->booking->reference.' is ready to install.',
                ['esim_order_id' => $order->id],
            );
        }

        return response()->json(['data' => [
            'id' => $order->id,
            'status' => $order->status,
            'provider_order_id' => $order->provider_order_id,
        ]]);
    }
}
