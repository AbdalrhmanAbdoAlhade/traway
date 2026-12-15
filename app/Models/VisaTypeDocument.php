<?php

namespace App\Models;

use App\Support\HasTranslatableColumns;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VisaTypeDocument extends Model
{
    use HasTranslatableColumns;

    protected $fillable = [
        'visa_type_id',
        'name', 'name_ar', 'name_en',
        'code', 'format', 'is_required', 'sort_order',
    ];

    protected array $bilingualMaps = [
        'name' => ['ar' => 'name_ar', 'en' => 'name_en'],
    ];

    protected function casts(): array
    {
        return ['is_required' => 'boolean'];
    }

    public function type(): BelongsTo
    {
        return $this->belongsTo(VisaType::class, 'visa_type_id');
    }
}
