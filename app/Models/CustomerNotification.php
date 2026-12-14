<?php

namespace App\Models;

use App\Enums\CustomerNotificationType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * إشعار العميل المحلي (مستقل عن Illuminate\Notifications\Database).
 */
class CustomerNotification extends Model
{
    protected $fillable = [
        'customer_id',
        'type', 'category', 'priority',
        'title', 'body',
        'action_label', 'action_url', 'image_url',
        'notifiable_type', 'notifiable_id',
        'read_at', 'scheduled_at', 'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'type'         => CustomerNotificationType::class,
            'read_at'      => 'datetime',
            'scheduled_at' => 'datetime',
            'expires_at'   => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function notifiable(): MorphTo
    {
        return $this->morphTo();
    }

    public function isRead(): bool
    {
        return $this->read_at !== null;
    }

    public function isExpired(): bool
    {
        return $this->expires_at?->isPast() ?? false;
    }

    public function markAsRead(): bool
    {
        if ($this->read_at) {
            return false;
        }
        $this->forceFill(['read_at' => now()])->save();

        return true;
    }
}
