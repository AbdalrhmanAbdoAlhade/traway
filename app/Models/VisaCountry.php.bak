<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VisaCountry extends Model
{
    protected $fillable = [
        'code',
        'name',
        'region',
        'is_active',
        'responsible_partner_id',
        'image_path',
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