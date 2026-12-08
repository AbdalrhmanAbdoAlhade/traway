<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HotelProfile extends Model
{
    /** المرافق — نفس الشيبات في شاشة ملف الفندق */
    public const AMENITIES = [
        'free_wifi' => 'واي فاي مجاني',
        'private_beach' => 'شاطئ خاص',
        'pool' => 'حمام سباحة',
        'gym' => 'جيم',
        'spa' => 'سبا',
        'kids_club' => 'نادي أطفال',
        'restaurant' => 'مطعم',
        'parking' => 'مواقف سيارات',
        'room_service_24h' => 'خدمة غرف 24 ساعة',
        'airport_transfer' => 'نقل من المطار',
        'breakfast' => 'إفطار',
        'wheelchair_accessible' => 'مناسب لذوي الهمم',
    ];

    protected $fillable = [
        'partner_id', 'name', 'star_rating', 'city', 'address',
        'latitude', 'longitude', 'check_in_time', 'check_out_time',
        'reception_phone', 'description', 'cancellation_policy',
        'amenities', 'is_published', 'published_at',
    ];

    protected function casts(): array
    {
        return [
            'amenities' => 'array',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'is_published' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(HotelImage::class, 'partner_id', 'partner_id')->orderBy('sort_order');
    }

    public function roomTypes(): HasMany
    {
        return $this->hasMany(RoomType::class, 'partner_id', 'partner_id');
    }

    /**
     * العروض المرتبطة بهذا الفندق (polymorphic many-to-many عبر promotables).
     */
    public function promotions(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(
            Promotion::class,
            'promotables',
            'promotable_id',
            'promotion_id'
        )->wherePivot('promotable_type', 'hotel');
    }

    public function amenityLabels(): array
    {
        return collect($this->amenities ?? [])
            ->map(fn ($key) => self::AMENITIES[$key] ?? $key)
            ->all();
    }

    public function scopePublished(\Illuminate\Database\Eloquent\Builder $query): \Illuminate\Database\Eloquent\Builder
    {
        return $query->where('is_published', true);
    }
}
