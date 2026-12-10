<?php

namespace App\Models;
use App\Support\HasTranslatableColumns;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VisaOfferingDocument extends Model
{
     use HasFactory, HasTranslatableColumns;  // ← أضف HasTranslatableColumns

    protected $fillable = [
        'visa_offering_id',
        'name_ar', 'name_en',     // ← بدل 'name'
        'code',
        'format',
        'is_required',
        'sort_order',
    ];

    protected array $bilingualMaps = [
        'name' => ['ar' => 'name_ar', 'en' => 'name_en'],
    ];

    protected function casts(): array
    {
        return ['is_required' => 'boolean'];
    }

    public function offering(): BelongsTo
    {
        return $this->belongsTo(VisaOffering::class, 'visa_offering_id');
    }
}
