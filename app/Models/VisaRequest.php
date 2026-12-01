<?php

namespace App\Models;

use App\Enums\VisaRequestStatus;
use App\Enums\VisaType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * النسخة المصححة من VisaRequest.php
 * يستبدل app/Models/VisaRequest.php بالكامل.
 *
 * الإصلاحات:
 *  1) إضافة visa_type_id, amount, commission_amount, client_email, client_phone إلى $fillable
 *  2) إضافة casts لـ amount, commission_amount, visa_type_id
 *  3) إضافة علاقة catalogType() لربط الطلب بنوع التأشيرة في الكتالوج
 *  (مع الحفاظ على SUPPORTED_COUNTRIES, DOCUMENT_TYPES, progress(), generateReference())
 */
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

    /** أنواع المستندات المطلوبة لكل طلب — يطابق شاشة المراجعة */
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
            'visa_type' => VisaType::class,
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
     * نوع التأشيرة من الكتالوج (الربط بالكتالوج).
     * اسم العلاقة type() ليتطابق مع AdminBookingService (->with('type:id,name')).
     */
    public function type(): BelongsTo
    {
        return $this->belongsTo(VisaType::class, 'visa_type_id');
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
        $reviewed = $this->documents()->whereIn('status', ['approved', 'rejected'])->count();

        return ['reviewed' => $reviewed, 'total' => $total];
    }

    public static function generateReference(): string
    {
        do {
            $ref = 'TW-' . random_int(10000, 99999);
        } while (static::where('reference', $ref)->exists());

        return $ref;
    }
}
