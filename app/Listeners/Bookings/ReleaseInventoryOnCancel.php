<?php

namespace App\Listeners\Bookings;

use App\Events\Bookings\BookingCancelled;
use App\Services\Booking\BookingService;

/**
 * The cancellation transaction already releases inventory. This listener is
 * the idempotent safety net (releaseInventory checks metadata), so a future
 * cancellation path still releases the hold exactly once.
 */
class ReleaseInventoryOnCancel
{
    public function __construct(private readonly BookingService $bookings) {}

    public function handle(BookingCancelled $event): void
    {
        $this->bookings->releaseInventory($event->booking);
    }
}
