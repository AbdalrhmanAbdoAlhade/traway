<?php

namespace App\Enums;

enum SupportTicketPriority: string
{
    case Low    = 'low';
    case Normal = 'normal';
    case High   = 'high';
    case Urgent = 'urgent';

    public function label(): string
    {
        return match ($this) {
            self::Low    => 'منخفضة',
            self::Normal => 'عادية',
            self::High   => 'مرتفعة',
            self::Urgent => 'عاجلة',
        };
    }

    /** ترتيب للأولوية عند الفرز (الأعلى أولًا) */
    public function weight(): int
    {
        return match ($this) {
            self::Low    => 1,
            self::Normal => 2,
            self::High   => 3,
            self::Urgent => 4,
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
