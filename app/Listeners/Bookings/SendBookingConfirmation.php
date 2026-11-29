<?php

namespace App\Listeners\Bookings;

use App\Events\Bookings\BookingConfirmed;
use App\Services\Support\NotificationService;

class SendBookingConfirmation
{
    public function __construct(private readonly NotificationService $notifications) {}

    public function handle(BookingConfirmed $event): void
    {
        $booking = $event->booking;

        $this->notifications->send(
            $booking->user,
            'booking.confirmed',
            'Booking confirmed',
            'Your booking '.$booking->reference.' has been confirmed.',
            ['booking_id' => $booking->getKey(), 'reference' => $booking->reference],
            '/bookings/'.$booking->getKey(),
        );
    }
}
