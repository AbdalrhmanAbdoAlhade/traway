<?php

namespace App\Listeners\Tours;

use App\Events\Tours\TourSubmittedForReview;
use App\Services\Support\NotificationService;

class NotifyAdminsOfTourSubmission
{
    public function __construct(private readonly NotificationService $notifications) {}

    public function handle(TourSubmittedForReview $event): void
    {
        $tour = $event->tour;

        $this->notifications->sendToPlatformStaff(
            'tour.submitted',
            'Tour awaiting review',
            ($tour->organization?->name ?? 'A partner').' submitted "'
                .($tour->title['en'] ?? $tour->title['ar'] ?? 'tour #'.$tour->getKey()).'" for review.',
            ['tour_id' => $tour->getKey(), 'organization_id' => $tour->organization_id],
        );
    }
}
