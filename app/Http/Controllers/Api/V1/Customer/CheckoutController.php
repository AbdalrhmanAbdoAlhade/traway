<?php

namespace App\Http\Controllers\Api\V1\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Booking\CreateCheckoutRequest;
use App\Http\Resources\BookingResource;
use App\Http\Resources\CheckoutSessionResource;
use App\Http\Resources\PaymentResource;
use App\Models\CheckoutSession;
use App\Services\Booking\BookingService;
use App\Services\Booking\CheckoutService;
use App\Services\Payments\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CheckoutController extends Controller
{
    public function __construct(
        private readonly CheckoutService $checkout,
        private readonly BookingService $bookings,
        private readonly PaymentService $payments,
    ) {}

    public function store(CreateCheckoutRequest $request): JsonResponse
    {
        $session = $this->checkout->createQuote(
            $request->user(),
            (string) $request->validated('service'),
            (array) $request->validated('selection'),
            $request->validated('coupon_code'),
            $request->validated('idempotency_key'),
        );

        return (new CheckoutSessionResource($session))->response()->setStatusCode(201);
    }

    public function show(Request $request, CheckoutSession $checkout): CheckoutSessionResource
    {
        $this->authorizeOwner($request, $checkout);

        return new CheckoutSessionResource($checkout);
    }

    public function revalidate(Request $request, CheckoutSession $checkout): CheckoutSessionResource
    {
        $this->authorizeOwner($request, $checkout);

        return new CheckoutSessionResource($this->checkout->revalidate($checkout, $request->user()));
    }

    public function acceptPrice(Request $request, CheckoutSession $checkout): CheckoutSessionResource
    {
        $this->authorizeOwner($request, $checkout);

        return new CheckoutSessionResource($this->checkout->acceptPrice($checkout, $request->user()));
    }

    /**
     * Create the booking and open the payment attempt in one step.
     */
    public function start(Request $request, CheckoutSession $checkout): JsonResponse
    {
        $this->authorizeOwner($request, $checkout);

        $booking = $this->checkout->start($checkout, $request->user());

        if ((int) $booking->total_cents === 0) {
            $booking = $this->bookings->confirm($booking, null, $request->user());

            return response()->json([
                'data' => new BookingResource($booking),
                'payment' => null,
                'gateway' => ['available' => true, 'message' => 'No payment is required for this booking.'],
            ], 201);
        }

        $result = $this->payments->createForBooking($booking, $request->user());

        return response()->json([
            'data' => new BookingResource($booking->refresh()),
            'payment' => new PaymentResource($result['payment']),
            'gateway' => $result['gateway'],
        ], 201);
    }

    public function abandon(Request $request, CheckoutSession $checkout): CheckoutSessionResource
    {
        $this->authorizeOwner($request, $checkout);

        return new CheckoutSessionResource($this->checkout->abandon($checkout, $request->user()));
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        return CheckoutSessionResource::collection(
            CheckoutSession::query()
                ->where('user_id', $request->user()->getKey())
                ->latest('id')
                ->paginate(min(max((int) $request->integer('per_page', 20), 1), 100))
        );
    }

    private function authorizeOwner(Request $request, CheckoutSession $checkout): void
    {
        abort_unless((int) $checkout->user_id === (int) $request->user()->getKey(), 404);
    }
}
