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
     * الرحلات المرتبطة بالعرض (type = trip).
     */
    public function trips(): BelongsToMany
    {
        return $this->belongsToMany(
            Trip::class,
            'promotables',
            'promotion_id',
            'promotable_id'
        )->wherePivot('promotable_type', 'trip');
    }

    /**
     * الفنادق المرتبطة بالعرض (type = hotel).
     */
    public function hotels(): BelongsToMany
    {
        return $this->belongsToMany(
            HotelProfile::class,
            'promotables',
            'promotion_id',
            'promotable_id'
        )->wherePivot('promotable_type', 'hotel');
    }

    /**
     * الباقات المميزة المرتبطة بالعرض (type = package).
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
     * باقات eSIM المرتبطة بالعرض (type = esim).
     */
    public function esims(): BelongsToMany
    {
        return $this->belongsToMany(
            EsimPackage::class,
            'promotables',
            'promotion_id',
            'promotable_id'
        )->wherePivot('promotable_type', 'esim');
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
