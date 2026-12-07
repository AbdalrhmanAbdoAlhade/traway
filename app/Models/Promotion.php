<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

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

    /**
     * All entities associated with this promotion.
     */
    public function promotables()
    {
        return $this->morphToMany(
            Model::class,
            'promotable',
            'promotables',
            'promotion_id',
            'promotable_id'
        );
    }

    /**
     * Flights associated with this promotion.
     */
    public function flights(): BelongsToMany
    {
        return $this->belongsToMany(
            Flight::class,
            'promotables',
            'promotion_id',
            'promotable_id'
        )->wherePivot('promotable_type', 'flight');
    }

    /**
     * Hotels associated with this promotion.
     */
    public function hotels(): BelongsToMany
    {
        return $this->belongsToMany(
            Hotel::class,
            'promotables',
            'promotion_id',
            'promotable_id'
        )->wherePivot('promotable_type', 'hotel');
    }

    /**
     * Featured packages associated with this promotion.
     */
    public function packages(): BelongsToMany
    {
        return $this->belongsToMany(
            FeaturedPackage::class,
            'promotables',
            'promotion_id',
            'promotable_id'
        )->wherePivot('promotable_type', 'package');
    }

    /**
     * Check whether the promotion is currently active.
     */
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
