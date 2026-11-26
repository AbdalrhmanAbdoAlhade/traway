<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Refund;
use App\Services\Finance\RefundService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RefundController extends Controller
{
    public function __construct(private RefundService $refunds)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'status'     => ['nullable', 'string', 'in:pending,completed,failed,cancelled'],
            'booking_id' => ['nullable', 'integer', 'exists:bookings,id'],
            'per_page'   => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $query = Refund::query()->with('booking:id,reference,total_cents,organization_id');

        if (! empty($validated['status'])) {
            $query->where('status', $validated['status']);
        }
        if (! empty($validated['booking_id'])) {
            $query->where('booking_id', $validated['booking_id']);
        }

        return response()->json(
            $query->orderByDesc('id')->paginate($validated['per_page'] ?? 20)
        );
    }

    public function show(Refund $refund): JsonResponse
    {
        $refund->load([
            'booking:id,reference,total_cents,commission_cents,organization_id',
        ]);

        return response()->json(['data' => $refund]);
    }

    public function complete(Request $request, Refund $refund): JsonResponse
    {
        if (! $request->user()->hasRole('platform_super_admin')) {
            abort(403, 'Only platform administrators can complete refunds.');
        }

        $result = $this->refunds->complete($refund, $request->user()->id);

        return response()->json([
            'data'    => $result['refund'],
            'ledger'  => $result['entries'],
        ]);
    }

    public function cancel(Request $request, Refund $refund): JsonResponse
    {
        if (! $request->user()->hasRole('platform_super_admin')) {
            abort(403, 'Only platform administrators can cancel refunds.');
        }

        return response()->json([
            'data' => $this->refunds->cancel($refund),
        ]);
    }
}