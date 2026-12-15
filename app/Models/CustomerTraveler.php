<?php

namespace App\Models;

use App\Enums\CustomerGender;
use App\Enums\TravelerIdType;
use App\Enums\TravelerRelationship;
use App\Support\HasTranslatableColumns;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * مسافر مرتبط بحساب العميل (نفسه/زوج/طفل/والد/...).
 * يستخدمه العميل عند الحجز بدل إعادة إدخال البيانات.
 */
class CustomerTraveler extends Model
{
    use SoftDeletes, HasTranslatableColumns;

    protected $fillable = [
        'customer_id',
        'full_name', 'name_ar', 'name_en',
        'id_type', 'id_number',
        'nationality', 'gender', 'birth_date',
        'relationship',
        'passport_number', 'passport_issuer',
        'passport_issue_date', 'passport_expiry_date',
        'phone', 'email', 'photo_path', 'notes',
        'is_primary',
    ];

    protected array $bilingualMaps = [
        'name' => ['ar' => 'name_ar', 'en' => 'name_en'],
    ];

    protected function casts(): array
    {
        return [
            'id_type'                 => TravelerIdType::class,
            'gender'                  => CustomerGender::class,
            'relationship'            => TravelerRelationship::class,
            'birth_date'              => 'date',
            'passport_issue_date'     => 'date',
            'passport_expiry_date'    => 'date',
            'is_primary'              => 'boolean',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /** هل جواز السفر منتهي أو قارب على الانتهاء (≤ 6 شهور)؟ */
    public function passportExpiringSoon(int $months = 6): bool
    {
        if (! $this->passport_expiry_date) {
            return false;
        }

        return $this->passport_expiry_date->copy()->subMonths($months)->isPast();
    }

    public function passportExpired(): bool
    {
        return $this->passport_expiry_date?->isPast() ?? false;
    }

    /** اسم العرض: اللغة الحالية مع fallback ثم full_name */
    public function displayName(): string
    {
        return $this->localized('name') ?: $this->full_name;
    }
}
