<?php

namespace App\Http\Controllers\Api\V1\Customer;

use App\Http\Controllers\Controller;
use App\Models\EsimOrder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EsimController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $orders = EsimOrder::query()
            ->whereHas('booking', fn ($q) => $q->where('user_id', $request->user()->getKey()))
            ->with(['package', 'booking:id,reference,status'])
            ->latest('id')
            ->paginate(min(max((int) $request->integer('per_page', 20), 1), 100));

        return response()->json($orders);
    }

    public function show(Request $request, EsimOrder $order): JsonResponse
    {
        abort_unless(
            $order->booking !== null && (int) $order->booking->user_id === (int) $request->user()->getKey(),
            404
        );

        $order->load(['package', 'booking:id,reference,status']);

        $payload = null;

        if (in_array($order->status, [EsimOrder::STATUS_ISSUED, EsimOrder::STATUS_ACTIVATED], true)) {
            $payload = $order->activation_payload;
        }

        return response()->json([
            'data' => [
                'id' => $order->id,
                'status' => $order->status,
                'package' => $order->package,
                'booking' => $order->booking,
                'activation' => $payload,
                'activated_at' => $order->activated_at?->toISOString(),
            ],
        ]);
    }
}
