<?php

namespace App\Models;

use App\Enums\VisaRequestStatus;
use App\Enums\VisaType as VisaTypeEnum;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class VisaRequest extends Model
{
    use HasFactory, SoftDeletes;

    /** الدول المسندة للشركة — من شاشة الطلبات */
    public const SUPPORTED_COUNTRIES = [
        'AE' => 'الإمارات',
        'TR' => 'تركيا',
        'GE' => 'جورجيا',
        'AZ' => 'أذربيجان',
    ];

    /** أنواع المستندات المطلوبة لكل طلب */
    public const DOCUMENT_TYPES = [
        'passport' => ['label' => 'صورة جواز السفر', 'optional' => false],
        'personal_photo' => ['label' => 'صورة شخصية حديثة', 'optional' => false],
        'bank_statement' => ['label' => 'كشف حساب بنكي', 'optional' => false],
        'flight' => ['label' => 'حجز طيران', 'optional' => false],
        'hotel' => ['label' => 'حجز الفندق', 'optional' => true],
    ];

    protected $fillable = [
    'reference',
    'partner_id',
    'customer_id',
    'client_name',
    'client_email',
    'client_phone',
    'country_code',
    'visa_type_id',
    'visa_offering_id',
    'visa_type',
    'validity_days',
    'amount',
    'commission_amount',
    'status',
    'submitted_at',
];

    protected function casts(): array
    {
        return [
            'visa_type' => VisaTypeEnum::class,
            'visa_type_id' => 'integer',
            'amount' => 'decimal:2',
            'commission_amount' => 'decimal:2',
            'status' => VisaRequestStatus::class,
            'submitted_at' => 'datetime',
        ];
    }

    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class);
    }

    /**
     * نوع التأشيرة من كتالوج التأشيرات.
     */
    public function type(): BelongsTo
    {
        return $this->belongsTo(VisaType::class, 'visa_type_id');
    }
public function offering(): BelongsTo
{
    return $this->belongsTo(VisaOffering::class, 'visa_offering_id');
}
    public function catalogType(): BelongsTo
    {
        return $this->type();
    }

    public function documents(): HasMany
    {
        return $this->hasMany(VisaDocument::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function progress(): array
    {
        $total = $this->documents()->count();

        $reviewed = $this->documents()
            ->whereIn('status', ['approved', 'rejected'])
            ->count();

        return [
            'reviewed' => $reviewed,
            'total' => $total,
        ];
    }
public static function supportedCountryLabel(?string $code): string
{
    $countries = [
        'AE' => ['ar' => 'الإمارات', 'en' => 'United Arab Emirates'],
        'TR' => ['ar' => 'تركيا', 'en' => 'Türkiye'],
        'GE' => ['ar' => 'جورجيا', 'en' => 'Georgia'],
        'AZ' => ['ar' => 'أذربيجان', 'en' => 'Azerbaijan'],
    ];

    if (! $code || ! isset($countries[$code])) {
        return $code ?? '';
    }

    $locale = app()->getLocale() === 'ar' ? 'ar' : 'en';

    return $countries[$code][$locale];
}

public static function supportedCountriesLocalized(): array
{
    $countries = [];

    foreach (array_keys(self::SUPPORTED_COUNTRIES) as $code) {
        $countries[$code] = self::supportedCountryLabel($code);
    }

    return $countries;
}
    public static function generateReference(): string
    {
        do {
            $ref = 'TW-' . random_int(10000, 99999);
        } while (static::where('reference', $ref)->exists());

        return $ref;
    }
}
