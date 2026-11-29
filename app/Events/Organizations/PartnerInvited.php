<?php

namespace App\Events\Organizations;

use App\Models\OrganizationApplication;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Platform staff created a partner manually and issued its owner activation
 * link. The plain token is carried here only and never persisted.
 */
class PartnerInvited
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly OrganizationApplication $application,
        public readonly string $plainToken,
    ) {}
}
