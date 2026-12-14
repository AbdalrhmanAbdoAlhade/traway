<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * سجل فني لمكالمات NDC API. بيتحذف بعد 30 يوم عن طريق: php artisan model:prune
 * (لازم يتضاف للـ scheduler في مرحلة الـ services).
 */
class FlightApiCall extends Model
{
    use MassPrunable;

    public const UPDATED_AT = null;

    protected $fillable = [
        'flight_booking_id', 'endpoint', 'environment', 'http_status',
        'correlation_id', 'ndc_booking_reference', 'duration_ms',
        'request_payload', 'response_payload', 'error_message',
    ];

    protected function casts(): array
    {
        return [
            'http_status' => 'integer',
            'duration_ms' => 'integer',
            'request_payload' => 'array',
            'response_payload' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(FlightBooking::class, 'flight_booking_id');
    }

    public function prunable(): Builder
    {
        return static::query()->where('created_at', '<=', now()->subDays(30));
    }
}