<?php

namespace App\Enums;

enum VisaDocumentStatus: string
{
    case NotUploaded = 'not_uploaded';
    case PendingReview = 'pending_review';
    case Approved = 'approved';
    case Rejected = 'rejected';

    public function label(): string
    {
        $ar = app()->getLocale() === 'ar';

        return match ($this) {
            self::NotUploaded => $ar ? 'لم يُرفع' : 'Not uploaded',
            self::PendingReview => $ar ? 'بانتظار المراجعة' : 'Pending review',
            self::Approved => $ar ? 'مقبول' : 'Approved',
            self::Rejected => $ar ? 'مرفوض' : 'Rejected',
        };
    }
}
