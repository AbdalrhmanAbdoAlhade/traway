<?php

namespace App\Models;

use App\Enums\SupportReplySenderType;
use App\Enums\SupportTicketPriority;
use App\Enums\SupportTicketStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * رد على تذكرة دعم فني.
 * sender_type: customer | agent | system
 */
class SupportTicketReply extends Model
{
    protected $fillable = [
        'support_ticket_id',
        'sender_type',
        'customer_id', 'user_id',
        'body',
        'attachment_path',
        'is_internal_note',
        'status_after', 'priority_after',
    ];

    protected function casts(): array
    {
        return [
            'sender_type'    => SupportReplySenderType::class,
            'is_internal_note' => 'boolean',
            'status_after'   => SupportTicketStatus::class,
            'priority_after' => SupportTicketPriority::class,
        ];
    }

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(SupportTicket::class, 'support_ticket_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isFromCustomer(): bool
    {
        return $this->sender_type === SupportReplySenderType::Customer;
    }

    public function isFromAgent(): bool
    {
        return $this->sender_type === SupportReplySenderType::Agent;
    }

    public function isSystem(): bool
    {
        return $this->sender_type === SupportReplySenderType::System;
    }
}
