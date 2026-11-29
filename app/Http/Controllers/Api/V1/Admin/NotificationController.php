<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public const TYPES = [
        'partner_application',
        'document_expired',
        'payout_ready',
        'esim_sync',
        'deletion_request',
        'refund',
    ];

    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'type' => ['sometimes', 'in:'.implode(',', self::TYPES)],
            'unread' => ['sometimes', 'boolean'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $query = $request->user()->notifications();

        if (! empty($validated['type'])) {
            $query->where('data->type', $validated['type']);
        }

        if (($validated['unread'] ?? false) === true) {
            $query->whereNull('read_at');
        }

        $page = $query->paginate($validated['per_page'] ?? 20);
        $page->through(fn ($item) => $this->payload($item));

        return response()->json($page);
    }

    public function unreadCount(Request $request): JsonResponse
    {
        $request->validate(['type' => ['sometimes', 'in:'.implode(',', self::TYPES)]]);

        $query = $request->user()->unreadNotifications();

        if ($request->filled('type')) {
            $query->where('data->type', $request->string('type')->toString());
        }

        return response()->json(['data' => ['count' => $query->count()]]);
    }

    public function markRead(Request $request, string $notification): JsonResponse
    {
        $item = $request->user()->notifications()->whereKey($notification)->firstOrFail();
        $item->markAsRead();

        return response()->json(['message' => 'Notification marked as read.']);
    }

    public function markAllRead(Request $request): JsonResponse
    {
        $request->validate(['type' => ['sometimes', 'in:'.implode(',', self::TYPES)]]);

        $query = $request->user()->unreadNotifications();

        if ($request->filled('type')) {
            $query->where('data->type', $request->string('type')->toString());
        }

        $query->update(['read_at' => now()]);

        return response()->json(['message' => 'Notifications marked as read.']);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload($item): array
    {
        $data = $item->data ?? [];
        $payload = $data['data'] ?? [];

        return [
            'id' => $item->id,
            'type' => $data['type'] ?? null,
            'title' => $data['title'] ?? null,
            'body' => $data['body'] ?? null,
            'target' => $payload['target'] ?? null,
            'data' => $payload,
            'read_at' => $item->read_at?->toISOString(),
            'created_at' => $item->created_at?->toISOString(),
        ];
    }
}
