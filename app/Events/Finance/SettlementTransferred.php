<?php

namespace App\Events\Finance;

use App\Models\PayoutRequest;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class SettlementTransferred
{
    use Dispatchable, SerializesModels;

    public function __construct(public readonly PayoutRequest $payout) {}
}
