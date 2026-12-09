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
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::New => 'جديد',
            self::Incomplete => 'مستندات ناقصة',
            self::ReadyForSubmission => 'جاهز للتقديم',
            self::Submitted => 'تم التقديم',
            self::Approved => 'مقبول',
            self::Rejected => 'مرفوض',
            self::Cancelled => 'ملغي',
        };
    }

    /** هل يسمح للعميل بإلغاء الطلب في هذه الحالة */
    public function isCancellableByCustomer(): bool
    {
        return in_array($this, [
            self::New,
            self::Incomplete,
            self::ReadyForSubmission,
            self::Submitted,
        ], true);
    }
}