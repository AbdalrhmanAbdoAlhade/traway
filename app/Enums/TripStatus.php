<?php

namespace App\Enums;

enum TripStatus: string
{
    case Draft = 'draft';
    case PendingReview = 'pending_review';
    case Published = 'published';
    case Archived = 'archived';
    case Ended = 'ended';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'مسودة',
            self::PendingReview => 'بالمراجعة',
            self::Published => 'منشورة',
            self::Archived => 'متوقفة',
            self::Ended => 'منتهية',
        };
    }
}
