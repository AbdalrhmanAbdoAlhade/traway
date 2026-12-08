<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class FeaturedPackage extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name',
        'destination',
        'nights',
        'price',
        'currency',
        'image_path',
        'includes',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'nights' => 'integer',
            'price' => 'decimal:2',
            'includes' => 'array',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * العروض المرتبطة بهذه الباقة المميزة (polymorphic many-to-many عبر promotables).
     */
    public function promotions(): BelongsToMany
    {
        return $this->belongsToMany(
            Promotion::class,
            'promotables',
            'promotable_id',
            'promotion_id'
        )->wherePivot('promotable_type', 'package');
    }
}

