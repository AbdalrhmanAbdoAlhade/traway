
<?php

namespace App\Models;

use App\Enums\TripStatus;
use App\Enums\TripType;
use App\Support\HasTranslatableColumns;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Trip extends Model
{
    use HasFactory, SoftDeletes, HasTranslatableColumns;

    protected $fillable = [
        'partner_id',
        'name_ar', 'name_en',                           // ← بدل name
        'type',
        'destination_ar', 'destination_en',              // ← بدل destination
        'region',
        'duration',
        'meeting_time_ar', 'meeting_time_en',            // ← بدل meeting_time
        'free_cancellation_hours',
        'description_ar', 'description_en',              // ← بدل description
        'adult_price',
        'child_price',
        'max_group_size',
        'commission_rate',
        'inclusions',
        'rating',
        'reviews_count',
        'guide_languages',
        'is_featured',
        'status',
        'rejection_reason',
        'published_at',
    ];

    /**
     * خريطة الترجمة:
     *   'logical_name' => ['ar' => 'column_ar', 'en' => 'column_en']
     *
     * الـ trait هيولّد أوتوماتيك:
     *   $trip->name        → القيمة باللغة الحالية
     *   $trip->name_i18n   → ['ar' => '...', 'en' => '...']
     */
    protected array $bilingualMaps = [
        'name'        => ['ar' => 'name_ar',        'en' => 'name_en'],
        'destination' => ['ar' => 'destination_ar', 'en' => 'destination_en'],
        'description' => ['ar' => 'description_ar', 'en' => 'description_en'],
        'meeting_time' => ['ar' => 'meeting_time_ar', 'en' => 'meeting_time_en'],
    ];

    /**
     * خلي الـ accessors الوهمية تظهر في toArray() تلقائياً.
     * (اختياري — الـ Resources بتستخدم localized() يدوياً)
     */
    protected $appends = ['name', 'destination', 'description', 'meeting_time'];

    protected function casts(): array
    {
        return [
            'type' => TripType::class,
            'adult_price' => 'decimal:2',
            'child_price' => 'decimal:2',
            'commission_rate' => 'decimal:2',
            'inclusions' => 'array',
            'guide_languages' => 'array',
            'rating' => 'decimal:2',
            'is_featured' => 'boolean',
            'status' => TripStatus::class,
            'published_at' => 'datetime',
            'max_group_size' => 'integer',
            'free_cancellation_hours' => 'integer',
        ];
    }

    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class);
    }

    public function departures(): HasMany
    {
        return $this->hasMany(TripDeparture::class);
    }

    public function images(): MorphMany
    {
        return $this->morphMany(Media::class, 'mediable');
    }

    public function itineraries(): HasMany
    {
        return $this->hasMany(TripItinerary::class)->orderBy('day_number');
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
