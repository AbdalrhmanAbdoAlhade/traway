<?php

namespace App\Listeners\Refunds;

use App\Events\Refunds\RefundProcessed;
use App\Services\Support\NotificationService;

class NotifyCustomerOfRefund
{
    public function __construct(private readonly NotificationService $notifications) {}

    public function handle(RefundProcessed $event): void
    {
        $refund = $event->refund;
        $booking = $refund->booking;

        if ($booking?->user === null) {
            return;
        }

        $this->notifications->send(
            $booking->user,
            'refund.succeeded',
            'Refund completed',
            'Your refund of '.number_format($refund->amount_cents / 100, 2)
                .' for booking '.$booking->reference.' has been completed.',
            ['refund_id' => $refund->getKey(), 'booking_id' => $booking->getKey()],
        );
    }
}
