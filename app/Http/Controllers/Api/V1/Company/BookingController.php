<?php

namespace App\Http\Controllers\Api\V1\Company;

use App\Http\Resources\BookingResource;
use App\Models\Booking;
use App\Services\Booking\BookingService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Tour-company booking desk. Rows are scoped by the tenant organization before
 * any policy check, so a foreign booking id is simply not found.
 */
class BookingController extends CompanyPortalController
{
    public function __construct(private readonly BookingService $bookings) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $organization = $this->organization($request);

        $this->authorize('viewAny', Booking::class);

        $validated = $request->validate([
            'status' => ['sometimes', Rule::in([
                Booking::STATUS_PENDING_PAYMENT,
                Booking::STATUS_CONFIRMED,
                Booking::STATUS_COMPLETED,
                Booking::STATUS_CANCELLED,
                Booking::STATUS_REFUNDED,
                Booking::STATUS_EXPIRED,
            ])],
            'q' => ['sometimes', 'string', 'max:100'],
            'from' => ['sometimes', 'date_format:Y-m-d'],
            'to' => ['sometimes', 'date_format:Y-m-d'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        return BookingResource::collection(
            $this->query($organization->getKey(), $validated)
                ->with(['tour.tour', 'tour.slot', 'user:id,name,email', 'payments', 'refunds'])
                ->paginate($validated['per_page'] ?? 20)
        );
    }

    public function show(Request $request, Booking $booking): BookingResource
    {
        $organization = $this->organization($request);

        $booking = $this->bookingIn($organization->getKey(), $booking);

        $this->authorize('view', $booking);

        return new BookingResource($booking->load([
            'tour.tour',
            'tour.slot',
            'tour.pickupPoint',
            'user:id,name,email,phone',
            'payments',
            'refunds',
            'statusHistories',
        ]));
    }

    public function cancel(Request $request, Booking $booking): BookingResource
    {
        $organization = $this->organization($request);

        $booking = $this->bookingIn($organization->getKey(), $booking);

        $this->authorize('cancel', $booking);

        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:3', 'max:1000'],
            'request_refund' => ['sometimes', 'boolean'],
        ]);

        $booking = $this->bookings->cancel(
            $booking,
            $request->user(),
            $validated['reason'],
            (bool) ($validated['request_refund'] ?? true),
        );

        return new BookingResource($booking->load($this->bookings->bookingRelations()));
    }

    public function export(Request $request): StreamedResponse
    {
        $organization = $this->organization($request);

        $this->authorize('export', Booking::class);

        $validated = $request->validate([
            'status' => ['sometimes', 'string', 'max:30'],
            'from' => ['sometimes', 'date_format:Y-m-d'],
            'to' => ['sometimes', 'date_format:Y-m-d'],
        ]);

        $query = $this->query($organization->getKey(), $validated)
            ->with(['user:id,name,email', 'tour.tour:id,title']);

        return response()->streamDownload(function () use ($query): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['reference', 'status', 'customer', 'email', 'tour', 'total_cents', 'currency', 'created_at']);

            $query->chunkById(500, function ($rows) use ($out): void {
                foreach ($rows as $booking) {
                    fputcsv($out, [
                        $booking->reference,
                        $booking->status,
                        $booking->user?->name,
                        $booking->user?->email,
                        data_get($booking->tour?->tour?->title, 'en'),
                        $booking->total_cents,
                        $booking->currency,
                        $booking->created_at?->toIso8601String(),
                    ]);
                }
            });

            fclose($out);
        }, 'company-bookings-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function query(int $organizationId, array $filters): Builder
    {
        $query = Booking::query()
            ->where('organization_id', $organizationId)
            ->where('service', Booking::SERVICE_TOUR)
            ->latest('id');

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['q'])) {
            $term = '%'.$filters['q'].'%';
            $query->where(fn ($q) => $q
                ->where('reference', 'like', $term)
                ->orWhere('contact_name', 'like', $term)
                ->orWhere('contact_email', 'like', $term));
        }

        if (! empty($filters['from'])) {
            $query->whereDate('created_at', '>=', $filters['from']);
        }

        if (! empty($filters['to'])) {
            $query->whereDate('created_at', '<=', $filters['to']);
        }

        return $query;
    }

    private function bookingIn(int $organizationId, Booking $booking): Booking
    {
        abort_unless(
            (int) $booking->organization_id === $organizationId
                && $booking->service === Booking::SERVICE_TOUR,
            404
        );

        return $booking;
    }
}
