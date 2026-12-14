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
    $offeringId = $this->request?->visa_offering_id;

    if ($offeringId) {
        $document = VisaOfferingDocument::query()
            ->where('visa_offering_id', $offeringId)
            ->where(fn ($q) => $q->where('code', $this->type)
                ->orWhere('name', $this->type)
                ->orWhere('name_ar', $this->type)
                ->orWhere('name_en', $this->type))
            ->first();

        if ($document?->localized('name')) {
            return $document->localized('name');
        }
    }

    $label = VisaRequest::DOCUMENT_TYPES[$this->type]['label'] ?? $this->type;

    return $label;
}
}