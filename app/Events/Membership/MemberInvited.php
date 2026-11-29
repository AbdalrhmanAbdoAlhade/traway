<?php

namespace App\Events\Membership;

use App\Models\Membership;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * A pending membership invitation. The plain token is only known at invitation
 * time (the database stores its hash), so it travels with the event.
 */
class MemberInvited
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public Membership $membership,
        public string $plainToken,
    ) {}
}
