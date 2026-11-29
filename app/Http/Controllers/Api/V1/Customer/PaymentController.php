<?php

namespace App\Http\Controllers\Api\V1\Customer;

use App\Http\Controllers\Controller;
use App\Http\Resources\PaymentResource;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\Refund;
use App\Services\Payments\PaymentService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PaymentController extends Controller
{
    public function __construct(private readonly PaymentService $payments) {}

    /**
     * Start (or resume) the payment attempt for a pending booking.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $validated = $request->validate([
            'status' => ['sometimes', 'in:pending,processing,captured,failed,refunded'],
            'service' => ['sometimes', 'in:flight,hotel,tour,visa,esim'],
            'from' => ['sometimes', 'date'],
            'to' => ['sometimes', 'date', 'after_or_equal:from'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $query = Payment::query()
            ->with('booking:id,reference,service')
            ->where('user_id', $request->user()->getKey())
            ->latest('id');

        if (! empty($validated['status'])) {
            $query->where('status', $validated['status']);
        }

        if (! empty($validated['service'])) {
            $query->whereHas('booking', fn ($booking) => $booking->where('service', $validated['service']));
        }

        if (! empty($validated['from'])) {
            $query->whereDate('created_at', '>=', $validated['from']);
        }

        if (! empty($validated['to'])) {
            $query->whereDate('created_at', '<=', $validated['to']);
        }

        return PaymentResource::collection($query->paginate($validated['per_page'] ?? 20));
    }

    public function summary(Request $request): JsonResponse
    {
        $year = (int) $request->integer('year', (int) now()->year);
        $from = CarbonImmutable::create($year, 1, 1)->startOfDay();
        $to = $from->endOfYear();

        $paid = Payment::query()
            ->where('user_id', $request->user()->getKey())
            ->where('status', Payment::STATUS_CAPTURED)
            ->whereBetween('captured_at', [$from, $to])
            ->sum('amount_cents');

        $refunded = Refund::query()
            ->whereHas('booking', fn ($booking) => $booking->where('user_id', $request->user()->getKey()))
            ->where('status', Refund::STATUS_SUCCEEDED)
            ->whereBetween('succeeded_at', [$from, $to])
            ->sum('amount_cents');

        return response()->json(['data' => [
            'year' => $year,
            'currency' => 'USD',
            'total_paid_cents' => (int) $paid,
            'total_refunded_cents' => (int) $refunded,
        ]]);
    }

    public function store(Request $request, Booking $booking): JsonResponse
    {
        abort_unless((int) $booking->user_id === (int) $request->user()->getKey(), 404);

        $validated = $request->validate([
            'payment_method_id' => ['nullable', 'integer', 'exists:payment_methods,id'],
            'idempotency_key' => ['nullable', 'string', 'max:100'],
        ]);

        $method = null;

        if (! empty($validated['payment_method_id'])) {
            $method = $request->user()->paymentMethods()->findOrFail((int) $validated['payment_method_id']);
        }

        $result = $this->payments->createForBooking($booking, $request->user(), $method, [
            'idempotency_key' => $validated['idempotency_key'] ?? null,
        ]);

        return response()->json([
            'data' => new PaymentResource($result['payment']),
            'gateway' => $result['gateway'],
        ], 201);
    }

    public function show(Request $request, Payment $payment): PaymentResource
    {
        abort_unless((int) $payment->user_id === (int) $request->user()->getKey(), 404);

        return new PaymentResource($payment);
    }
}
