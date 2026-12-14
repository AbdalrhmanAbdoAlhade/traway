<?php

namespace App\Models;
use App\Support\HasTranslatableColumns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VisaType extends Model
{
    use HasTranslatableColumns;

    protected $fillable = [
        'visa_country_id', 'name', 'name_ar', 'name_en', 'code', 'price', 'stay_days',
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
        $isAr = app()->getLocale() === 'ar';
        $parts = [];

        if ($this->stay_days) {
            $parts[] = $isAr
                ? "الإقامة: {$this->stay_days} يوم"
                : "Stay: {$this->stay_days} days";
        }
        if ($this->processing_days_min) {
            $parts[] = $isAr
                ? "المعالجة: {$this->processing_days_min}-{$this->processing_days_max} أيام عمل"
                : "Processing: {$this->processing_days_min}-{$this->processing_days_max} business days";
        }

        $parts[] = $this->entries === 'multiple'
            ? ($isAr ? 'دخول متعدد' : 'Multiple entry')
            : ($isAr ? 'دخول واحد' : 'Single entry');

        return implode(' · ', $parts);
    }
}
