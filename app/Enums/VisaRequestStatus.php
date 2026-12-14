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
        $ar = app()->getLocale() === 'ar';

        return match ($this) {
            self::New => $ar ? 'جديد' : 'New',
            self::Incomplete => $ar ? 'مستندات ناقصة' : 'Incomplete documents',
            self::ReadyForSubmission => $ar ? 'جاهز للتقديم' : 'Ready for submission',
            self::Submitted => $ar ? 'تم التقديم' : 'Submitted',
            self::Approved => $ar ? 'مقبول' : 'Approved',
            self::Rejected => $ar ? 'مرفوض' : 'Rejected',
            self::Cancelled => $ar ? 'ملغي' : 'Cancelled',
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