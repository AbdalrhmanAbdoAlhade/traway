<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Country extends Model
{
    protected $fillable = [
        'code',
        'name_ar',
        'name_en',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'name_ar' => 'array',
            'name_en' => 'array',
            'is_active' => 'boolean',
        ];
    }
}
