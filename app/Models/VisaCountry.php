<?php

namespace App\Models;
use App\Support\HasTranslatableColumns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VisaCountry extends Model
{
    use HasTranslatableColumns;

    protected $fillable = [
        'code',
        'name', 'name_ar', 'name_en',
        'region',
        'is_active',
        'responsible_partner_id',
        'image_path',
    ];

    protected array $bilingualMaps = [
        'name' => ['ar' => 'name_ar', 'en' => 'name_en'],
    ];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function types(): HasMany
    {
        return $this->hasMany(VisaType::class)->orderBy('sort_order');
    }

    public function responsiblePartner(): BelongsTo
    {
        return $this->belongsTo(Partner::class, 'responsible_partner_id');
    }
}
