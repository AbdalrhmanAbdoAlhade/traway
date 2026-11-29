<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\RefundResource;
use App\Models\Refund;
use App\Services\Finance\RefundService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

class RefundController extends Controller
{
    public function __construct(private readonly RefundService $refunds) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $validated = $request->validate([
            'status' => ['sometimes', Rule::in([
                Refund::STATUS_PENDING_APPROVAL,
                Refund::STATUS_APPROVED,
                Refund::STATUS_REJECTED,
                Refund::STATUS_PROCESSING,
                Refund::STATUS_SUCCEEDED,
                Refund::STATUS_FAILED,
                Refund::STATUS_CANCELLED,
            ])],
            'booking_id' => ['sometimes', 'integer', 'exists:bookings,id'],
            'payment_id' => ['sometimes', 'integer', 'exists:payments,id'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $query = Refund::query()
            ->with(['booking:id,reference,total_cents,organization_id', 'payment:id,reference,status,provider'])
            ->latest('id');

        if (! empty($validated['status'])) {
            $query->where('status', $validated['status']);
        }

        if (! empty($validated['booking_id'])) {
            $query->where('booking_id', $validated['booking_id']);
        }

        if (! empty($validated['payment_id'])) {
            $query->where('payment_id', $validated['payment_id']);
        }

        return RefundResource::collection($query->paginate($validated['per_page'] ?? 20));
    }

    public function show(Refund $refund): RefundResource
    {
        return new RefundResource($refund->load([
            'booking:id,reference,total_cents,commission_cents,organization_id',
            'payment:id,reference,status,provider,amount_cents',
            'statusHistories',
        ]));
    }

    public function approve(Request $request, Refund $refund): RefundResource
    {
        return new RefundResource($this->refunds->approve($refund, $request->user()));
    }

    public function reject(Request $request, Refund $refund): RefundResource
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:3', 'max:1000'],
        ]);

        return new RefundResource($this->refunds->reject($refund, $request->user(), $validated['reason']));
    }

    public function startProcessing(Request $request, Refund $refund): RefundResource
    {
        $validated = $request->validate([
            'manual_reference' => ['nullable', 'string', 'max:100'],
            'receipt' => ['nullable', 'file', 'max:'.(int) config('traway.uploads.max_kb', 10240), 'mimes:pdf,jpg,jpeg,png'],
        ]);

        $path = $request->hasFile('receipt')
            ? $request->file('receipt')->store('refund-receipts/'.$refund->getKey(), 'local')
            : null;

        return new RefundResource(
            $this->refunds->startProcessing($refund, $request->user(), $validated['manual_reference'] ?? null, $path)
        );
    }

    public function complete(Request $request, Refund $refund): JsonResponse
    {
        $validated = $request->validate([
            'manual_reference' => ['nullable', 'string', 'max:100'],
            'receipt' => ['nullable', 'file', 'max:'.(int) config('traway.uploads.max_kb', 10240), 'mimes:pdf,jpg,jpeg,png'],
        ]);

        $path = $request->hasFile('receipt')
            ? $request->file('receipt')->store('refund-receipts/'.$refund->getKey(), 'local')
            : null;

        $refund = $this->refunds->complete($refund, $request->user(), $validated['manual_reference'] ?? null, $path);

        return response()->json(['data' => new RefundResource($refund)]);
    }

    public function fail(Request $request, Refund $refund): RefundResource
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:3', 'max:1000'],
        ]);

        return new RefundResource($this->refunds->fail($refund, $request->user(), $validated['reason']));
    }

    public function cancel(Request $request, Refund $refund): RefundResource
    {
        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        return new RefundResource($this->refunds->cancel($refund, $request->user(), $validated['reason'] ?? null));
    }
}
