<?php

namespace App\Http\Controllers\Api\V1\Organization;

use App\Http\Controllers\Controller;
use App\Models\Organization;
use App\Services\Authorization\TenantResolver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * D19/D29/D37: each partner workspace sees only notifications addressed to its
 * current organization. The token is bound to one membership, so a user who
 * belongs to two organizations never sees the other tenant's inbox here.
 */
class NotificationController extends Controller
{
    private const CATEGORY_PREFIXES = [
        'bookings' => ['booking.', 'tour.', 'visa.'],
        'finance' => ['payout.', 'settlement.', 'refund.'],
        'team' => ['employee.', 'membership.', 'invitation.'],
    ];

    public function index(Request $request, Organization $organization, TenantResolver $tenants): JsonResponse
    {
        $this->assertTenant($request, $organization, $tenants);

        $validated = $request->validate([
            'category' => ['sometimes', 'in:bookings,finance,team'],
            'type' => ['sometimes', 'string', 'max:100'],
            'unread' => ['sometimes', 'boolean'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $query = $this->query($request, $organization);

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

        $page = $query->paginate($validated['per_page'] ?? 20);
        $page->through(fn ($item) => $this->payload($item));

        return response()->json($page);
    }

    public function unreadCount(Request $request, Organization $organization, TenantResolver $tenants): JsonResponse
    {
        $this->assertTenant($request, $organization, $tenants);

        return response()->json(['data' => [
            'count' => $this->query($request, $organization)->whereNull('read_at')->count(),
        ]]);
    }

    public function markRead(
        Request $request,
        Organization $organization,
        string $notification,
        TenantResolver $tenants,
    ): JsonResponse {
        $this->assertTenant($request, $organization, $tenants);

        $item = $this->query($request, $organization)->whereKey($notification)->firstOrFail();
        $item->markAsRead();

        return response()->json(['message' => 'Notification marked as read.']);
    }

    public function markAllRead(Request $request, Organization $organization, TenantResolver $tenants): JsonResponse
    {
        $this->assertTenant($request, $organization, $tenants);

        $this->query($request, $organization)->whereNull('read_at')->update(['read_at' => now()]);

        return response()->json(['message' => 'Notifications marked as read.']);
    }

    private function query(Request $request, Organization $organization)
    {
        return $request->user()->notifications()
            ->where('data->data->organization_id', $organization->getKey());
    }

    private function assertTenant(Request $request, Organization $organization, TenantResolver $tenants): void
    {
        $membership = $tenants->membershipFor($request->user());

        abort_unless(
            $membership !== null && (int) $membership->organization_id === (int) $organization->getKey(),
            403
        );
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
