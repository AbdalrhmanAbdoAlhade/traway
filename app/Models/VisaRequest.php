<?php

namespace App\Models;

use App\Enums\VisaRequestStatus;
use App\Enums\VisaType;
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

    /** أنواع المستندات المطلوبة لكل طلب — يطابق شاشة المراجعة */
    public const DOCUMENT_TYPES = [
        'passport' => ['label' => 'صورة جواز السفر', 'optional' => false],
        'personal_photo' => ['label' => 'صورة شخصية حديثة', 'optional' => false],
        'bank_statement' => ['label' => 'كشف حساب بنكي', 'optional' => false],
        'flight' => ['label' => 'حجز طيران', 'optional' => false],
        'hotel' => ['label' => 'حجز الفندق', 'optional' => true],
    ];

    protected $fillable = [
        'reference', 'partner_id', 'client_name', 'country_code',
        'visa_type', 'validity_days', 'status', 'submitted_at',
    ];

    protected function casts(): array
    {
        return [
            'visa_type' => VisaType::class,
            'status' => VisaRequestStatus::class,
            'submitted_at' => 'datetime',
        ];
    }

    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(VisaDocument::class);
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
