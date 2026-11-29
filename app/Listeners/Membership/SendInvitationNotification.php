<?php

namespace App\Listeners\Membership;

use App\Events\Membership\MemberInvited;
use App\Notifications\OrganizationInvitation;
use Illuminate\Support\Facades\Notification;

/**
 * Emails the invitation link. Runs synchronously so the plain token is never
 * written into the queue payload.
 */
class SendInvitationNotification
{
    public function handle(MemberInvited $event): void
    {
        $user = $event->membership->user;

        if ($user === null || $user->email === null) {
            return;
        }

        Notification::route('mail', $user->email)
            ->notify(new OrganizationInvitation($event->membership, $event->plainToken));
    }
}
