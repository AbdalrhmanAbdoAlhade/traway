<?php

namespace App\Enums;

enum VisaRequestStatus: string
{
    case New = 'new';
    case Incomplete = 'incomplete';
    case ReadyForSubmission = 'ready_for_submission';
    case Submitted = 'submitted';
    case Approved = 'approved';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::New => 'جديد',
            self::Incomplete => 'مستندات ناقصة',
            self::ReadyForSubmission => 'جاهز للتقديم',
            self::Submitted => 'تم التقديم',
            self::Approved => 'مقبول',
            self::Rejected => 'مرفوض',
        };
    }
}
