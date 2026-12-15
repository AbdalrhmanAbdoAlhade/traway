<?php

namespace App\Models;
use App\Support\HasTranslatableColumns;

use App\Enums\PartnerType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;


class Partner extends Model
{
    use SoftDeletes, HasTranslatableColumns;

   protected $fillable = [
    'type',
    'name', 'name_ar', 'name_en',
    'cover_image_path',
    'city', 'city_ar', 'city_en',
    'status',
    'commission_rate',
];

    protected array $bilingualMaps = [
        'name' => ['ar' => 'name_ar', 'en' => 'name_en'],
        'city' => ['ar' => 'city_ar', 'en' => 'city_en'],
    ];

    protected function casts(): array
    {
        return [
            'type' => PartnerType::class,
            'commission_rate' => 'decimal:2',
        ];
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function employeeRoles(): HasMany
    {
        return $this->hasMany(EmployeeRole::class);
    }

    public function payouts(): HasMany
    {
        return $this->hasMany(PartnerPayout::class);
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function isSuspended(): bool
    {
        return $this->status === 'suspended';
    }

    public function isHotel(): bool
    {
        return $this->type === PartnerType::Hotel;
    }

    public function isTourismCompany(): bool
    {
        return $this->type === PartnerType::TourismCompany;
    }

    public function hotelProfile(): HasOne
    {
        return $this->hasOne(HotelProfile::class);
    }

    public function roomTypes(): HasMany
    {
        return $this->hasMany(RoomType::class);
    }

    public function hotelBookings(): HasMany
    {
        return $this->hasMany(HotelBooking::class);
    }

    // -------- مستندات الشركة/الفندق --------

    public function documents(): HasMany
    {
        return $this->hasMany(PartnerDocument::class);
    }

    public function hasExpiredDocuments(): bool
    {
        return $this->documents()->where('expiry_date', '<', today())->exists();
    }
}
