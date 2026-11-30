<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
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
}
