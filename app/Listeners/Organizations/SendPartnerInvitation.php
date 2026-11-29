<?php

namespace App\Listeners\Organizations;

use App\Events\Organizations\PartnerInvited;
use App\Notifications\PartnerActivationInvitation;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Throwable;

class SendPartnerInvitation
{
    public function handle(PartnerInvited $event): void
    {
        $application = $event->application;

        if ($application->email === null || $application->email === '') {
            return;
        }

        try {
            Notification::route('mail', $application->email)
                ->notify(new PartnerActivationInvitation($application, $event->plainToken));
        } catch (Throwable $e) {
            Log::error('Partner activation email failed', [
                'application_id' => $application->getKey(),
                'error' => $e->getMessage(),
            ]);
        }
    }
}
