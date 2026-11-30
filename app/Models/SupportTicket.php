<?php

namespace App\Models;

use App\Enums\SupportTicketCategory;
use App\Enums\SupportTicketPriority;
use App\Enums\SupportTicketStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * تذكرة دعم فني مرفوعة من العميل.
 */
class SupportTicket extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'customer_id',
        'reference', 'subject', 'description',
        'category', 'status', 'priority',
        'related_type', 'related_id',
        'assigned_to',
        'first_response_at', 'resolved_at', 'closed_at', 'last_reply_at',
        'replies_count', 'customer_rating', 'customer_feedback',
    ];

    protected function casts(): array
    {
        return [
            'category'          => SupportTicketCategory::class,
            'status'            => SupportTicketStatus::class,
            'priority'          => SupportTicketPriority::class,
            'first_response_at' => 'datetime',
            'resolved_at'       => 'datetime',
            'closed_at'         => 'datetime',
            'last_reply_at'     => 'datetime',
            'replies_count'     => 'integer',
            'customer_rating'   => 'integer',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function assignedTo(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function replies(): HasMany
    {
        return $this->hasMany(SupportTicketReply::class)
            ->where('is_internal_note', false)
            ->oldest();
    }

    /** كل الردود بما فيها الملاحظات الداخلية (للأدمن) */
    public function allReplies(): HasMany
    {
        return $this->hasMany(SupportTicketReply::class)->oldest();
    }

    public function related(): MorphTo
    {
        return $this->morphTo();
    }

    // ===== Helpers =====

    public function isOpen(): bool
    {
        return $this->status?->isOpen() ?? false;
    }

    public function isClosed(): bool
    {
        return $this->status === SupportTicketStatus::Closed;
    }

    public function canReopen(): bool
    {
        return $this->status?->canReopen() ?? false;
    }

    /** توليد مرجع فريد للتذكرة: TK-YYYY-NNNNNN */
    public static function generateReference(): string
    {
        $year = now()->year;
        do {
            $ref = sprintf('TK-%d-%06d', $year, random_int(1, 999999));
        } while (static::withTrashed()->where('reference', $ref)->exists());

        return $ref;
    }

    public function scopeOpen($q)
    {
        return $q->whereIn('status', [
            SupportTicketStatus::Open->value,
            SupportTicketStatus::PendingAgent->value,
            SupportTicketStatus::AwaitingCustomer->value,
            SupportTicketStatus::Reopened->value,
        ]);
    }
}
