<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VisaOfferingDocument extends Model
{
    protected $fillable = ['visa_offering_id', 'name', 'code', 'format', 'is_required', 'sort_order'];

    protected function casts(): array
    {
        return ['is_required' => 'boolean'];
    }

    public function offering(): BelongsTo
    {
        return $this->belongsTo(VisaOffering::class, 'visa_offering_id');
    }
}