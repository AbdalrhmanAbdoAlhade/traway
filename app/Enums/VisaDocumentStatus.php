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
        return match ($this) {
            self::NotUploaded => 'لم يُرفع',
            self::PendingReview => 'بانتظار المراجعة',
            self::Approved => 'مقبول',
            self::Rejected => 'مرفوض',
        };
    }
}
