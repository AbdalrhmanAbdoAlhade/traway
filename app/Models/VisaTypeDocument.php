<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VisaTypeDocument extends Model
{
    protected $fillable = ['visa_type_id', 'name', 'code', 'format', 'is_required', 'sort_order'];

    protected function casts(): array
    {
        return ['is_required' => 'boolean'];
    }

    public function type(): BelongsTo
    {
        return $this->belongsTo(VisaType::class, 'visa_type_id');
    }
}