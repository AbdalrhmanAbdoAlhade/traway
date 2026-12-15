<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Trip;
use App\Models\TripDeparture;
use App\Models\User;
use App\Models\Customer;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BookingService
{
    public function __construct(private readonly ActivityLogger $activityLogger)
    {
    }

    public function list(User $user, array $filters): \Illuminate\Contracts\Pagination\LengthAwarePaginator
    {
        return Booking::query()
            ->where('partner_id', $user->partner_id)
            ->with(['trip:id,name,name_ar,name_en,destination,destination_ar,destination_en', 'departure'])
            ->when($filters['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->when($filters['trip_id'] ?? null, fn ($q, $id) => $q->where('trip_id', $id))
            ->when($filters['q'] ?? null, function ($q, $s) {
                $q->where(fn ($w) => $w->where('reference', 'like', "%{$s}%")
                    ->orWhere('client_name', 'like', "%{$s}%")
                    ->orWhere('client_phone', 'like', "%{$s}%"));
            })
            ->latest()
            ->paginate($filters['per_page'] ?? 15);
    }

   public function create(User $user, array $data): Booking
{
    return DB::transaction(function () use ($user, $data) {
        /** @var TripDeparture $departure */
        $departure = TripDeparture::query()
            ->whereKey($data['departure_id'])
            ->where('trip_id', $data['trip_id'])
            ->lockForUpdate()
            ->firstOrFail();

        $seats = (int) $data['adults'] + (int) $data['children'];

        if ($departure->seatsAvailable() < $seats) {
            throw ValidationException::withMessages(['seats' => __('messages.no_seats_available')]);
        }

        $trip = $departure->trip;

        $booking = Booking::create([
            'reference' => Booking::generateReference(),
            'partner_id' => $user->partner_id,
            'trip_id' => $trip->id,
            'departure_id' => $departure->id,
            'customer_id' => ! empty($data['client_email'])
                ? Customer::where('email', $data['client_email'])->value('id')
                : null,
            'client_name' => $data['client_name'],
            'client_phone' => $data['client_phone'] ?? null,
            'client_email' => $data['client_email'] ?? null,
            'adults' => $data['adults'],
            'children' => $data['children'] ?? 0,
            'total_amount' => $data['adults'] * $trip->adult_price + ($data['children'] ?? 0) * ($trip->child_price ?? 0),
            'status' => BookingStatus::Pending,
            'notes' => $data['notes'] ?? null,
        ]);

        $departure->increment('seats_booked', $seats);
        $departure->update(['status' => $departure->seatsAvailable() === 0 ? 'full' : 'available']);

        $this->activityLogger->log($user, 'bookings', 'created', "أضاف حجز «{$booking->reference}» للعميل {$booking->client_name}", $booking);

        return $booking->load(['trip', 'departure']);
    });
}

    public function confirm(User $user, Booking $booking): Booking
    {
        $this->ensureSamePartner($user, $booking);

        if ($booking->status === BookingStatus::Cancelled) {
            throw ValidationException::withMessages(['status' => __('messages.booking_cancelled')]);
        }

        $booking->update(['status' => BookingStatus::Confirmed]);
        $this->activityLogger->log($user, 'bookings', 'confirmed', "أكد حجز «{$booking->reference}»", $booking);

        return $booking->fresh();
    }


public function cancel(User $user, Booking $booking): Booking
{
    return DB::transaction(function () use ($user, $booking) {

        $lockedBooking = Booking::query()
            ->whereKey($booking->id)
            ->lockForUpdate()
            ->firstOrFail();

        $this->ensureSamePartner($user, $lockedBooking);

        if (! in_array($lockedBooking->status, [
            BookingStatus::Pending,
            BookingStatus::Confirmed,
        ], true)) {
            throw ValidationException::withMessages([
                'status' => [__('messages.booking_cancel_not_allowed')],
            ]);
        }

        $departure = null;

        if ($lockedBooking->departure_id) {
            $departure = TripDeparture::query()
                ->whereKey($lockedBooking->departure_id)
                ->lockForUpdate()
                ->first();
        }

        $lockedBooking->update([
            'status' => BookingStatus::Cancelled,
        ]);

        if ($departure) {
            $seats = (int) $lockedBooking->adults
                + (int) $lockedBooking->children;

            $newBookedSeats = max(
                0,
                (int) $departure->seats_booked - $seats
            );

            $departure->update([
                'seats_booked' => $newBookedSeats,
                'status' => $newBookedSeats >= (int) $departure->seats_total
                    ? 'full'
                    : 'available',
            ]);
        }

        $this->activityLogger->log(
            $user,
            'bookings',
            'cancelled',
            "ألغى حجز «{$lockedBooking->reference}»",
            $lockedBooking
        );

        return $lockedBooking->fresh(['trip', 'departure']);
    }, 3);
}

public function verifyQr(User $user, string $token): Booking
{
    $booking = Booking::query()
        ->where('partner_id', $user->partner_id)
        ->where('qr_token_hash', hash('sha256', $token))
        ->with(['trip', 'departure'])
        ->first();

    if (! $booking) {
        abort(404, 'QR code غير صالح أو لا يخص هذه الشركة.');
    }

    return $booking;
}
    private function ensureSamePartner(User $user, Booking $booking): void
    {
        if ($booking->partner_id !== $user->partner_id) {
            abort(403);
        }
    }
}
