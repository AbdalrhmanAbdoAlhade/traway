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
        $ar = app()->getLocale() === 'ar';

        return match ($this) {
            self::Draft => $ar ? 'مسودة' : 'Draft',
            self::PendingReview => $ar ? 'بالمراجعة' : 'Pending review',
            self::Published => $ar ? 'منشورة' : 'Published',
            self::Archived => $ar ? 'متوقفة' : 'Archived',
            self::Ended => $ar ? 'منتهية' : 'Ended',
        };
    }
}
