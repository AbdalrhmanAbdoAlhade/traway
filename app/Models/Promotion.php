<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Promotion extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'title',
        'service',
        'destination',
        'discount_percent',
        'image_path',
        'is_featured',
        'is_active',
        'starts_at',
        'ends_at',
    ];

    protected function casts(): array
    {
        return [
            'discount_percent' => 'integer',
            'is_featured' => 'boolean',
            'is_active' => 'boolean',
            'starts_at' => 'date',
            'ends_at' => 'date',
        ];
    }

    public function isLive(): bool
    {
        if (! $this->is_active) {
            return false;
        }
        $today = today();

        return ($this->starts_at === null || $today->gte($this->starts_at))
            && ($this->ends_at === null || $today->lte($this->ends_at));
    }
}
