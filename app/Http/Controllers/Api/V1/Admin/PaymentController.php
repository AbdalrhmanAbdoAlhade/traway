<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\PaymentResource;
use App\Models\Payment;
use App\Services\Payments\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

class PaymentController extends Controller
{
    public function __construct(private readonly PaymentService $payments) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $validated = $request->validate([
            'status' => ['sometimes', Rule::in([
                Payment::STATUS_PENDING,
                Payment::STATUS_AUTHORIZED,
                Payment::STATUS_CAPTURED,
                Payment::STATUS_FAILED,
                Payment::STATUS_VOIDED,
            ])],
            'booking_id' => ['sometimes', 'integer', 'exists:bookings,id'],
            'provider' => ['sometimes', 'string', 'max:30'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $query = Payment::query()->with('booking:id,reference,status')->latest('id');

        if (! empty($validated['status'])) {
            $query->where('status', $validated['status']);
        }

        if (! empty($validated['booking_id'])) {
            $query->where('booking_id', $validated['booking_id']);
        }

        if (! empty($validated['provider'])) {
            $query->where('provider', $validated['provider']);
        }

        return PaymentResource::collection($query->paginate($validated['per_page'] ?? 20));
    }

    public function show(Payment $payment): PaymentResource
    {
        return new PaymentResource($payment->load('booking:id,reference,status,total_cents'));
    }

    /**
     * Record an out-of-band capture (bank transfer). A reference is mandatory:
     * this is the evidence the money arrived.
     */
    public function capture(Request $request, Payment $payment): JsonResponse
    {
        $validated = $request->validate([
            'reference' => ['required', 'string', 'max:100'],
            'provider_fee_cents' => ['nullable', 'integer', 'min:0'],
            'receipt' => ['nullable', 'file', 'max:'.(int) config('traway.uploads.max_kb', 10240), 'mimes:pdf,jpg,jpeg,png'],
        ]);

        $path = $request->hasFile('receipt')
            ? $request->file('receipt')->store('payment-receipts/'.$payment->getKey(), 'local')
            : null;

        $payment = $this->payments->recordManualCapture(
            $payment,
            $request->user(),
            $validated['reference'],
            $path,
            isset($validated['provider_fee_cents']) ? (int) $validated['provider_fee_cents'] : null,
        );

        return response()->json(['data' => new PaymentResource($payment)]);
    }

    public function fail(Request $request, Payment $payment): PaymentResource
    {
        $validated = $request->validate([
            'failure_code' => ['nullable', 'string', 'max:100'],
        ]);

        return new PaymentResource($this->payments->markFailed($payment, $validated['failure_code'] ?? null));
    }
}
