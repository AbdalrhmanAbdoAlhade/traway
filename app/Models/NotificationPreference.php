<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NotificationPreference extends Model
{
    public const CATEGORIES = ['bookings', 'offers', 'payments'];

    public const CHANNELS = ['in_app', 'email', 'sms', 'push'];

    protected $fillable = [
        'user_id',
        'preferences',
    ];

    protected function casts(): array
    {
        return [
            'preferences' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return array<string, array<string, bool>>
     */
    public static function defaults(): array
    {
        $defaults = [];

        foreach (self::CATEGORIES as $category) {
            foreach (self::CHANNELS as $channel) {
                $defaults[$category][$channel] = in_array($channel, ['in_app', 'email'], true);
            }
        }

        return $defaults;
    }
}
