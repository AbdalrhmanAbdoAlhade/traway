<?php

namespace App\Models;
use App\Support\HasTranslatableColumns;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class RoomType extends Model
{
    use HasFactory, SoftDeletes, HasTranslatableColumns;

    protected $fillable = [
        'partner_id', 'name', 'name_ar', 'name_en', 'bed_type', 'bed_type_ar', 'bed_type_en', 'area_sqm', 'max_adults',
        'max_children', 'total_rooms', 'base_price', 'breakfast_included',
        'image_path', 'is_published',
    ];

    protected array $bilingualMaps = [
        'name' => ['ar' => 'name_ar', 'en' => 'name_en'],
        'bed_type' => ['ar' => 'bed_type_ar', 'en' => 'bed_type_en'],
    ];

    protected function casts(): array
    {
        return [
            'base_price' => 'decimal:2',
            'breakfast_included' => 'boolean',
            'is_published' => 'boolean',
        ];
    }

    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class);
    }

    public function rooms(): HasMany
    {
        return $this->hasMany(Room::class);
    }

    public function rates(): HasMany
    {
        return $this->hasMany(RoomRate::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(HotelBooking::class);
    }

    public function priceForDate(string $date): float
    {
        return (float) ($this->rates()->whereDate('date', $date)->value('price') ?? $this->base_price);
    }

    public function scopePublished($query)
    {
        return $query->where('is_published', true);
    }

    /** نص الكارت: حتى 2 بالغين · 30 غرفة */
    public function capacitySummary(): string
    {
        $guests = $this->max_adults + $this->max_children;
        $isAr = app()->getLocale() === 'ar';

        if ($isAr) {
            return $this->max_children > 0
                ? "حتى {$guests} أفراد · {$this->total_rooms} غرفة"
                : "حتى {$this->max_adults} بالغين · {$this->total_rooms} غرفة";
        }

        return $this->max_children > 0
            ? "Up to {$guests} guests · {$this->total_rooms} rooms"
            : "Up to {$this->max_adults} adults · {$this->total_rooms} rooms";
    }
}
