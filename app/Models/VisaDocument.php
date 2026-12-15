<?php

namespace App\Models;

use App\Enums\VisaDocumentStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VisaDocument extends Model
{
    protected $fillable = [
        'visa_request_id', 'customer_document_id', 'type', 'file_path', 'original_name', 'size_bytes',
        'is_optional', 'status', 'rejection_reason', 'reviewed_by', 'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => VisaDocumentStatus::class,
            'is_optional' => 'boolean',
            'reviewed_at' => 'datetime',
        ];
    }

    public function request(): BelongsTo
    {
        return $this->belongsTo(VisaRequest::class, 'visa_request_id');
    }

    /** المستند الأصلي المحفوظ للعميل (لو المستند اتربط من مكتبة العميل بدل رفع جديد) */
    public function customerDocument(): BelongsTo
    {
        return $this->belongsTo(CustomerDocument::class, 'customer_document_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
  

public function label(): string
{
    $request = $this->request;
    $locale = app()->getLocale();

    $document = null;

    $matchesDocument = function ($query) {
        $query->where('code', $this->type)
            ->orWhere('name', $this->type)
            ->orWhere('name_ar', $this->type)
            ->orWhere('name_en', $this->type);
    };

    // مستندات عروض الشركات
    if ($request?->visa_offering_id) {
        $document = VisaOfferingDocument::query()
            ->where('visa_offering_id', $request->visa_offering_id)
            ->where($matchesDocument)
            ->first();
    }

    // مستندات كتالوج أنواع التأشيرات
    if (! $document && $request?->visa_type_id) {
        $document = VisaTypeDocument::query()
            ->where('visa_type_id', $request->visa_type_id)
            ->where($matchesDocument)
            ->first();
    }

    if ($document) {
        $label = $document->localized('name');

        if (filled($label)) {
            return $label;
        }
    }

    // المستندات الثابتة للطلبات اليدوية
    $fixedLabels = [
        'passport' => [
            'ar' => 'صورة جواز السفر',
            'en' => 'Passport Copy',
        ],
        'personal_photo' => [
            'ar' => 'صورة شخصية حديثة',
            'en' => 'Recent Personal Photo',
        ],
        'bank_statement' => [
            'ar' => 'كشف حساب بنكي',
            'en' => 'Bank Statement',
        ],
        'flight' => [
            'ar' => 'حجز طيران',
            'en' => 'Flight Booking',
        ],
        'hotel' => [
            'ar' => 'حجز الفندق',
            'en' => 'Hotel Booking',
        ],
    ];

    if (isset($fixedLabels[$this->type])) {
        return $fixedLabels[$this->type][$locale]
            ?? $fixedLabels[$this->type]['ar'];
    }

    return $this->type;
}

}