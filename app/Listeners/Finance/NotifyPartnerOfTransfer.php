<?php

namespace App\Listeners\Finance;

use App\Events\Finance\SettlementTransferred;
use App\Models\Organization;
use App\Services\Support\NotificationService;

class NotifyPartnerOfTransfer
{
    public function __construct(private readonly NotificationService $notifications) {}

    public function handle(SettlementTransferred $event): void
    {
        $payout = $event->payout;
        $organization = Organization::query()->find($payout->organization_id);

        if ($organization === null) {
            return;
        }

        $this->notifications->sendToOrganization(
            $organization,
            'payout.transferred',
            'Payout sent',
            'Payout '.$payout->reference.' of '.number_format($payout->amount_cents / 100, 2).' has been sent.',
            ['payout_id' => $payout->getKey()],
        );
    }
}
