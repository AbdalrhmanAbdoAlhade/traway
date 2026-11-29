<?php

namespace App\Http\Controllers\Api\V1\Customer;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    private const CATEGORY_PREFIXES = [
        'bookings' => ['booking.', 'visa.'],
        'offers' => ['offer.', 'promo.'],
        'payments' => ['payment.', 'refund.', 'payout.'],
    ];

    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'category' => ['sometimes', 'in:bookings,offers,payments'],
            'type' => ['sometimes', 'string', 'max:100'],
            'unread' => ['sometimes', 'boolean'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $query = $request->user()->notifications();

        if (! empty($validated['category'])) {
            $prefixes = self::CATEGORY_PREFIXES[$validated['category']];
            $query->where(function ($builder) use ($prefixes) {
                foreach ($prefixes as $prefix) {
                    $builder->orWhere('data->type', 'like', $prefix.'%');
                }
            });
        }

        if (! empty($validated['type'])) {
            $query->where('data->type', $validated['type']);
        }

        if (($validated['unread'] ?? false) === true) {
            $query->whereNull('read_at');
        }

        $page = $query->paginate(min(max((int) ($validated['per_page'] ?? 20), 1), 100));

        $page->through(fn ($item) => $this->payload($item));

        return response()->json($page);
    }

    public function unreadCount(Request $request): JsonResponse
    {
        return response()->json(['data' => ['count' => $request->user()->unreadNotifications()->count()]]);
    }

    public function show(Request $request, string $notification): JsonResponse
    {
        $item = $request->user()->notifications()->whereKey($notification)->firstOrFail();

        return response()->json(['data' => $this->payload($item)]);
    }

    public function destroy(Request $request, string $notification): JsonResponse
    {
        $request->user()->notifications()->whereKey($notification)->firstOrFail()->delete();

        return response()->json(null, 204);
    }

    public function markRead(Request $request, string $notification): JsonResponse
    {
        $item = $request->user()->notifications()->whereKey($notification)->firstOrFail();
        $item->markAsRead();

        return response()->json(['message' => 'Notification marked as read.']);
    }

    public function markAllRead(Request $request): JsonResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return response()->json(['message' => 'All notifications marked as read.']);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload($item): array
    {
        $data = $item->data ?? [];
        $type = $data['type'] ?? null;
        $payload = $data['data'] ?? [];
        $target = $payload['target'] ?? $this->targetFor($type, $payload);

        return [
            'id' => $item->id,
            'type' => $type,
            'category' => match (true) {
                str_starts_with((string) $type, 'booking.') || str_starts_with((string) $type, 'visa.') => 'bookings',
                str_starts_with((string) $type, 'offer.') || str_starts_with((string) $type, 'promo.') => 'offers',
                str_starts_with((string) $type, 'payment.')
                    || str_starts_with((string) $type, 'refund.')
                    || str_starts_with((string) $type, 'payout.') => 'payments',
                default => null,
            },
            'title' => $data['title'] ?? null,
            'body' => $data['body'] ?? null,
            'data' => $payload,
            'target' => $target,
            'action_url' => $data['action_url'] ?? null,
            'read_at' => $item->read_at?->toISOString(),
            'created_at' => $item->created_at?->toISOString(),
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{screen:string,id:mixed}|null
     */
    private function targetFor(?string $type, array $payload): ?array
    {
        foreach ([
            'booking' => ['screen' => 'BookingDetails', 'id' => $payload['booking_id'] ?? null],
            'payment' => ['screen' => 'PaymentDetails', 'id' => $payload['payment_id'] ?? null],
            'refund' => ['screen' => 'PaymentDetails', 'id' => $payload['refund_id'] ?? null],
            'visa' => ['screen' => 'VisaApplication', 'id' => $payload['visa_application_id'] ?? null],
        ] as $prefix => $target) {
            if (str_starts_with((string) $type, $prefix.'.')) {
                return $target['id'] === null ? null : $target;
            }
        }

        return null;
    }
}
