<?php

namespace App\Enums;

enum TourStatus: string
{
    case DRAFT          = 'draft';
    case PENDING_REVIEW = 'pending_review';
    case PUBLISHED      = 'published';
    case REJECTED       = 'rejected';
    case PAUSED         = 'paused';

    public function isBookable(): bool
    {
        return $this === self::PUBLISHED;
    }
}