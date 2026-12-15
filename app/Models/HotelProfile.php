<?php

namespace App\Models;
use App\Support\HasTranslatableColumns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HotelProfile extends Model
{
    use HasTranslatableColumns;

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

    protected array $bilingualMaps = [
        'name' => ['ar' => 'name_ar', 'en' => 'name_en'],
        'city' => ['ar' => 'city_ar', 'en' => 'city_en'],
        'address' => ['ar' => 'address_ar', 'en' => 'address_en'],
        'description' => ['ar' => 'description_ar', 'en' => 'description_en'],
        'cancellation_policy' => ['ar' => 'cancellation_policy_ar', 'en' => 'cancellation_policy_en'],
    ];

    protected $fillable = [
        'partner_id', 'name', 'name_ar', 'name_en', 'star_rating', 'city', 'city_ar', 'city_en', 'address', 'address_ar', 'address_en',
        'latitude', 'longitude', 'check_in_time', 'check_out_time',
        'reception_phone', 'description', 'description_ar', 'description_en', 'cancellation_policy', 'cancellation_policy_ar', 'cancellation_policy_en',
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
        $isAr = app()->getLocale() === 'ar';

        return collect($this->amenities ?? [])
            ->map(fn ($key) => $isAr
                ? (self::AMENITIES[$key] ?? $key)
                : ucwords(str_replace('_', ' ', $key)))
            ->all();
    }

    public function scopePublished(\Illuminate\Database\Eloquent\Builder $query): \Illuminate\Database\Eloquent\Builder
    {
        return $query->where('is_published', true);
    }
}
