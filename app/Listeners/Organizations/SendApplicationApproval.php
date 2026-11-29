<?php

namespace App\Listeners\Organizations;

use App\Events\Organizations\OrganizationApplicationApproved;
use App\Notifications\PartnerActivationInvitation;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Throwable;

class SendApplicationApproval
{
    public function handle(OrganizationApplicationApproved $event): void
    {
        $application = $event->application;

        if ($application->email === null || $application->email === '') {
            return;
        }

        try {
            Notification::route('mail', $application->email)
                ->notify(new PartnerActivationInvitation($application, $event->plainToken));
        } catch (Throwable $e) {
            // The activation token is also returned to the operator, so a mail
            // outage must not make an already-approved application look failed.
            Log::error('Partner activation email failed', [
                'application_id' => $application->getKey(),
                'error' => $e->getMessage(),
            ]);
        }
    }
}
