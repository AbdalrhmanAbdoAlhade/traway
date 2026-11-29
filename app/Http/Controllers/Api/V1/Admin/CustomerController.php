<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\User;
use App\Models\VisaApplication;
use Illuminate\Http\JsonResponse;

class CustomerController extends Controller
{
    public function show(User $user): JsonResponse
    {
        $user->load(['memberships.organization:id,name,type,status']);

        $bookings = Booking::query()
            ->where('user_id', $user->getKey())
            ->selectRaw('status, COUNT(*) as count, COALESCE(SUM(total_cents), 0) as total_cents')
            ->groupBy('status')
            ->get();

        $captured = Payment::query()
            ->where('user_id', $user->getKey())
            ->where('status', Payment::STATUS_CAPTURED)
            ->selectRaw('COUNT(*) as count, COALESCE(SUM(amount_cents), 0) as amount_cents')
            ->first();

        $refunded = Refund::query()
            ->whereHas('booking', fn ($query) => $query->where('user_id', $user->getKey()))
            ->where('status', Refund::STATUS_SUCCEEDED)
            ->sum('amount_cents');

        $recentBookings = Booking::query()
            ->where('user_id', $user->getKey())
            ->with(['organization:id,name,type'])
            ->latest('id')
            ->limit(10)
            ->get()
            ->map(fn (Booking $booking) => [
                'id' => $booking->id,
                'reference' => $booking->reference,
                'service' => $booking->service,
                'status' => $booking->status,
                'total_cents' => $booking->total_cents,
                'currency' => $booking->currency,
                'organization' => $booking->organization?->name,
                'created_at' => $booking->created_at?->toISOString(),
            ]);

        $visaApplications = VisaApplication::query()
            ->where('user_id', $user->getKey())
            ->selectRaw('status, COUNT(*) as count')
            ->groupBy('status')
            ->get();

        return response()->json([
            'data' => [
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'phone' => $user->phone,
                    'status' => $user->status,
                    'locale' => $user->locale,
                    'email_verified_at' => $user->email_verified_at?->toISOString(),
                    'created_at' => $user->created_at?->toISOString(),
                ],
                'memberships' => $user->memberships->map(fn ($membership) => [
                    'organization_id' => $membership->organization_id,
                    'organization' => $membership->organization?->name,
                    'type' => $membership->organization?->type,
                    'status' => $membership->status,
                    'is_owner' => (bool) $membership->is_owner,
                ])->values(),
                'bookings' => [
                    'by_status' => $bookings,
                    'total' => (int) $bookings->sum('count'),
                ],
                'payments' => [
                    'captured_count' => (int) ($captured->count ?? 0),
                    'captured_cents' => (int) ($captured->amount_cents ?? 0),
                    'refunded_cents' => (int) $refunded,
                ],
                'visa_applications' => $visaApplications,
                'recent_bookings' => $recentBookings,
            ],
        ]);
    }
}
