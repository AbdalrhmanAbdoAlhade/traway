<?php

namespace App\Http\Controllers\Api\V1\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Booking\CancelBookingRequest;
use App\Http\Requests\Booking\RequestRefundRequest;
use App\Http\Resources\BookingResource;
use App\Http\Resources\RefundResource;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\Refund;
use App\Services\Booking\BookingService;
use App\Services\Finance\RefundService;
use App\Services\Support\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class BookingController extends Controller
{
    public function __construct(
        private readonly BookingService $bookings,
        private readonly RefundService $refunds,
        private readonly NotificationService $notifications,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $validated = $request->validate([
            'status' => ['sometimes', 'string', 'in:pending_payment,confirmed,completed,cancelled,refunded,expired'],
            'service' => ['sometimes', 'string', 'in:tour,hotel,visa,esim,flight'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $query = Booking::query()
            ->where('user_id', $request->user()->getKey())
            ->with(['tour', 'hotel', 'visaApplication', 'esim', 'payments', 'refunds'])
            ->latest('id');

        if (! empty($validated['status'])) {
            $query->where('status', $validated['status']);
        }

        if (! empty($validated['service'])) {
            $query->where('service', $validated['service']);
        }

        return BookingResource::collection($query->paginate($validated['per_page'] ?? 20));
    }

    public function show(Request $request, Booking $booking): BookingResource
    {
        $this->authorizeOwner($request, $booking);

        return new BookingResource($booking->load($this->bookings->bookingRelations()));
    }

    public function cancellationPreview(Request $request, Booking $booking): JsonResponse
    {
        $this->authorizeOwner($request, $booking);

        $captured = (int) $booking->payments()
            ->where('status', Payment::STATUS_CAPTURED)
            ->sum('amount_cents');

        $refundable = 0;

        foreach ($booking->payments()->where('status', Payment::STATUS_CAPTURED)->get() as $payment) {
            $refundable += $this->refunds->remainingRefundable($payment);
        }

        $eligible = $this->refunds->isPolicyRefundEligible($booking);
        $refundCents = $eligible ? $refundable : 0;

        return response()->json(['data' => [
            'booking_id' => $booking->id,
            'reference' => $booking->reference,
            'currency' => 'USD',
            'paid_cents' => $captured,
            'refund_cents' => $refundCents,
            'fee_cents' => max(0, $captured - $refundCents),
            'policy_eligible' => $eligible,
            'expected_days' => $refundCents > 0 ? (int) config('traway.refund.processing_days', 7) : 0,
            'note' => $eligible
                ? 'The amount is an estimate until the partner confirms cancellation.'
                : 'The room rate is non-refundable or the free-cancellation deadline has passed; a manual exception may be requested.',
        ]]);
    }

    public function cancel(CancelBookingRequest $request, Booking $booking): BookingResource
    {
        $this->authorizeOwner($request, $booking);

        $booking = $this->bookings->cancel(
            $booking,
            $request->user(),
            (string) $request->validated('reason'),
            (bool) ($request->validated('request_refund') ?? true),
        );

        return new BookingResource($booking->load($this->bookings->bookingRelations()));
    }

    public function refunds(Request $request, Booking $booking): AnonymousResourceCollection
    {
        $this->authorizeOwner($request, $booking);

        return RefundResource::collection(
            $booking->refunds()->with('payment')->latest('id')->paginate(20)
        );
    }

    /**
     * A customer can ask for a manual-exception refund. It is only a request:
     * finance must approve and then confirm it.
     */
    public function requestRefund(RequestRefundRequest $request, Booking $booking): JsonResponse
    {
        $this->authorizeOwner($request, $booking);

        $payment = Payment::query()
            ->where('booking_id', $booking->getKey())
            ->whereKey((int) $request->validated('payment_id'))
            ->firstOrFail();

        $refund = $this->refunds->requestForBooking(
            $booking,
            $payment,
            (int) $request->validated('amount_cents'),
            (string) $request->validated('reason'),
            Refund::TYPE_MANUAL_EXCEPTION,
            $request->user(),
        );

        $this->notifications->sendToPlatformStaff(
            'refund',
            'Refund exception requested',
            'Booking '.$booking->reference.' has a manual refund request.',
            [
                'refund_id' => $refund->id,
                'booking_id' => $booking->id,
                'target' => ['screen' => 'AdminFinance', 'id' => $refund->id],
            ],
        );

        return (new RefundResource($refund))->response()->setStatusCode(201);
    }

    private function authorizeOwner(Request $request, Booking $booking): void
    {
        abort_unless((int) $booking->user_id === (int) $request->user()->getKey(), 404);
    }
}
