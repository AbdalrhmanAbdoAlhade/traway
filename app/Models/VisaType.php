<?php

namespace App\Models;
use App\Support\HasTranslatableColumns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VisaType extends Model
{
    protected $fillable = [
        'visa_country_id', 'name_ar', 'name_en', 'code', 'price', 'stay_days',
        'processing_days_min', 'processing_days_max', 'entries', 'is_active', 'sort_order',
    ];

    protected array $bilingualMaps = [
        'name' => ['ar' => 'name_ar', 'en' => 'name_en'],
    ];

    protected function casts(): array
    {
        return ['price' => 'decimal:2', 'is_active' => 'boolean'];
    }

    public function country(): BelongsTo
    {
        return $this->belongsTo(VisaCountry::class, 'visa_country_id');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(VisaTypeDocument::class)->orderBy('sort_order');
    }

    public function offerings(): HasMany
    {
        return $this->hasMany(VisaOffering::class);
    }

    public function requests(): HasMany
    {
        return $this->hasMany(VisaRequest::class);
    }

    public function summary(): string
    {
        $parts = [];
        if ($this->stay_days) {
            $parts[] = "الإقامة: {$this->stay_days} يوم";
        }
        if ($this->processing_days_min) {
            $parts[] = "المعالجة: {$this->processing_days_min}-{$this->processing_days_max} أيام عمل";
        }
        $parts[] = $this->entries === 'multiple' ? 'دخول متعدد' : 'دخول واحد';

        return implode(' · ', $parts);
    }
}
