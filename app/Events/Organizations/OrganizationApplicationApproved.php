<?php

namespace App\Events\Organizations;

use App\Models\OrganizationApplication;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * A partner join request was approved and an activation token was issued.
 * The plain token exists only in this event; the database stores its hash.
 */
class OrganizationApplicationApproved
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly OrganizationApplication $application,
        public readonly string $plainToken,
    ) {}
}
