<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VisaOffering extends Model
{
    protected $fillable = [
        'visa_type_id', 'partner_id', 'price',
        'processing_days_min', 'processing_days_max', 'is_active',
    ];

    protected function casts(): array
    {
        return ['price' => 'decimal:2', 'is_active' => 'boolean'];
    }

    public function type(): BelongsTo
    {
        return $this->belongsTo(VisaType::class, 'visa_type_id');
    }

    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(VisaOfferingDocument::class)->orderBy('sort_order');
    }

    public function requests(): HasMany
    {
        return $this->hasMany(VisaRequest::class, 'visa_offering_id');
    }
}