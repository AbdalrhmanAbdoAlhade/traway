<?php

namespace App\Models;

use App\Enums\TripStatus;
use App\Enums\TripType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Trip extends Model
{
    use HasFactory, SoftDeletes;

      protected $fillable = [
        'partner_id', 'name', 'type', 'destination', 'region', 'duration',
        'meeting_time', 'free_cancellation_hours',
        'description',
        'adult_price', 'child_price', 'max_group_size', 'commission_rate',
        'inclusions', 'status', 'rejection_reason', 'published_at',
    ];

    protected function casts(): array
    {
        return [
            'type' => TripType::class,
            'status' => TripStatus::class,
            'adult_price' => 'decimal:2',
            'child_price' => 'decimal:2',
            'commission_rate' => 'decimal:2',
            'inclusions' => 'array',
            'free_cancellation_hours' => 'integer',
            'published_at' => 'datetime',
        ];
    }

    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(TripImage::class)->orderBy('sort_order');
    }

    public function coverImage(): BelongsTo
    {
        return $this->belongsTo(TripImage::class, 'id')->where('is_cover', true);
    }

    public function departures(): HasMany
    {
        return $this->hasMany(TripDeparture::class)->orderBy('date');
    }

    public function itineraries(): HasMany
    {
        return $this->hasMany(TripItinerary::class)->orderBy('day')->orderBy('sort_order');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    /**
     * العروض المرتبطة بهذه الرحلة (polymorphic many-to-many عبر promotables).
     */
    public function promotions(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(
            Promotion::class,
            'promotables',
            'promotable_id',
            'promotion_id'
        )->wherePivot('promotable_type', 'trip');
    }

    public function totalSeats(): int
    {
        return (int) $this->departures()->sum('seats_total');
    }

    public function bookedSeats(): int
    {
        return (int) $this->departures()->sum('seats_booked');
    }

    public function occupancyPercent(): int
    {
        $total = $this->totalSeats();

        return $total > 0 ? (int) round($this->bookedSeats() / $total * 100) : 0;
    }

    public function netPricePerAdult(): float
    {
        return round((float) $this->adult_price * (1 - (float) $this->commission_rate / 100), 2);
    }

    public function scopePublished($query)
    {
        return $query->where('status', TripStatus::Published);
    }
}
