<?php

namespace App\Listeners\Visa;

use App\Events\Visa\VisaDocumentRejected;
use App\Services\Support\NotificationService;

class NotifyCustomerOfRejectedDocument
{
    public function __construct(private readonly NotificationService $notifications) {}

    public function handle(VisaDocumentRejected $event): void
    {
        $application = $event->application;

        if ($application->user === null) {
            return;
        }

        $this->notifications->send(
            $application->user,
            'visa.document_rejected',
            'Visa document needs attention',
            'A document was rejected: '.$event->reason,
            [
                'visa_application_id' => $application->getKey(),
                'document_id' => $event->document->getKey(),
            ],
            '/visa-applications/'.$application->getKey(),
        );
    }
}
