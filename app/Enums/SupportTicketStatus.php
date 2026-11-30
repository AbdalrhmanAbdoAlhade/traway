<?php

namespace App\Enums;

/**
 * حالة تذكرة الدعم الفني.
 *
 * تدفّق الحالة الموصى به:
 *   open → pending_agent → awaiting_customer → resolved → closed
 *                                                                ↓ (عميل يعيد الفتح)
 *                                                            reopened → pending_agent
 */
enum SupportTicketStatus: string
{
    case Open               = 'open';
    case PendingAgent       = 'pending_agent';
    case AwaitingCustomer   = 'awaiting_customer';
    case Resolved           = 'resolved';
    case Closed             = 'closed';
    case Reopened           = 'reopened';

    public function label(): string
    {
        return match ($this) {
            self::Open               => 'مفتوحة',
            self::PendingAgent       => 'بانتظار الدعم',
            self::AwaitingCustomer   => 'بانتظار رد العميل',
            self::Resolved           => 'تم الحل',
            self::Closed             => 'مغلقة',
            self::Reopened           => 'أُعيد فتحها',
        };
    }

    /** الحالات التي تعتبر "نشطة" (لم تُغلق بعد) */
    public function isOpen(): bool
    {
        return in_array($this, [
            self::Open,
            self::PendingAgent,
            self::AwaitingCustomer,
            self::Reopened,
        ], true);
    }

    /** هل يمكن للعميل إضافة رد على التذكرة في هذه الحالة؟ */
    public function customerCanReply(): bool
    {
        return in_array($this, [
            self::Open,
            self::PendingAgent,
            self::AwaitingCustomer,
            self::Reopened,
        ], true);
    }

    /** هل يمكن إعادة فتح التذكرة (من resolved/closed بواسطة العميل)؟ */
    public function canReopen(): bool
    {
        return in_array($this, [self::Resolved, self::Closed], true);
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
