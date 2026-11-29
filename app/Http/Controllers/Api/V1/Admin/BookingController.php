<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\BookingResource;
use App\Models\Booking;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BookingController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $validated = $request->validate([
            'status' => ['sometimes', Rule::in([
                Booking::STATUS_PENDING_PAYMENT,
                Booking::STATUS_CONFIRMED,
                Booking::STATUS_COMPLETED,
                Booking::STATUS_CANCELLED,
                Booking::STATUS_REFUNDED,
                Booking::STATUS_EXPIRED,
            ])],
            'service' => ['sometimes', Rule::in([
                Booking::SERVICE_FLIGHT,
                Booking::SERVICE_HOTEL,
                Booking::SERVICE_TOUR,
                Booking::SERVICE_ESIM,
                Booking::SERVICE_VISA,
            ])],
            'organization_id' => ['sometimes', 'integer', 'exists:organizations,id'],
            'q' => ['sometimes', 'string', 'max:100'],
            'from' => ['sometimes', 'date_format:Y-m-d'],
            'to' => ['sometimes', 'date_format:Y-m-d'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $query = $this->query($validated)->with([
            'user:id,name,email',
            'organization:id,name,type',
            'payments',
            'refunds',
        ]);

        return BookingResource::collection($query->paginate($validated['per_page'] ?? 20));
    }

    public function show(Booking $booking): BookingResource
    {
        return new BookingResource($booking->load([
            'user:id,name,email,phone',
            'organization:id,name,type',
            'tour',
            'hotel',
            'visaApplication',
            'esim',
            'flight.segments',
            'flight.passengers',
            'payments',
            'refunds',
            'statusHistories',
        ]));
    }

    public function export(Request $request): StreamedResponse
    {
        $validated = $request->validate([
            'status' => ['sometimes', 'string', 'max:30'],
            'service' => ['sometimes', 'string', 'max:20'],
            'organization_id' => ['sometimes', 'integer', 'exists:organizations,id'],
            'from' => ['sometimes', 'date_format:Y-m-d'],
            'to' => ['sometimes', 'date_format:Y-m-d'],
        ]);

        $query = $this->query($validated)->with(['user:id,name,email', 'organization:id,name']);

        return response()->streamDownload(function () use ($query): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [
                'reference', 'service', 'status', 'customer', 'customer_email',
                'organization', 'total_cents', 'currency', 'created_at',
            ]);

            $query->chunkById(500, function ($bookings) use ($out): void {
                foreach ($bookings as $booking) {
                    fputcsv($out, [
                        $booking->reference,
                        $booking->service,
                        $booking->status,
                        $booking->user?->name,
                        $booking->user?->email,
                        $booking->organization?->name,
                        $booking->total_cents,
                        $booking->currency,
                        $booking->created_at?->toIso8601String(),
                    ]);
                }
            });

            fclose($out);
        }, 'bookings-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function query(array $filters): Builder
    {
        $query = Booking::query()->latest('id');

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['service'])) {
            $query->where('service', $filters['service']);
        }

        if (! empty($filters['organization_id'])) {
            $query->where('organization_id', (int) $filters['organization_id']);
        }

        if (! empty($filters['q'])) {
            $term = '%'.$filters['q'].'%';
            $query->where(fn ($q) => $q
                ->where('reference', 'like', $term)
                ->orWhere('contact_email', 'like', $term)
                ->orWhere('contact_name', 'like', $term));
        }

        if (! empty($filters['from'])) {
            $query->whereDate('created_at', '>=', $filters['from']);
        }

        if (! empty($filters['to'])) {
            $query->whereDate('created_at', '<=', $filters['to']);
        }

        return $query;
    }
}
