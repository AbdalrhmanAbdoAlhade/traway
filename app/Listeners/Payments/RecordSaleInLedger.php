<?php

namespace App\Listeners\Payments;

use App\Events\Payments\PaymentCaptured;
use App\Services\Finance\PartnerLedgerService;

/**
 * Booking confirmation already writes the sale inside its transaction. This
 * listener is the idempotent event-driven guarantee (entry_key sale:{id}).
 */
class RecordSaleInLedger
{
    public function __construct(private readonly PartnerLedgerService $ledger) {}

    public function handle(PaymentCaptured $event): void
    {
        $payment = $event->payment;

        if ($payment->booking === null) {
            return;
        }

        $this->ledger->recordBookingSale($payment->booking, $event->actor?->getKey());
    }
}
