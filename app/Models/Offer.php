<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Offer extends Model
{
    use HasTranslations;

    public const CATEGORY_FLIGHT = 'flight';

    public const CATEGORY_HOTEL = 'hotel';

    public const CATEGORY_TOUR = 'tour';

    public const CATEGORY_ESIM = 'esim';

    protected $fillable = [
        'code',
        'category',
        'badge',
        'kind',
        'title',
        'sub',
        'body',
        'image_path',
        'target_screen',
        'starts_at',
        'ends_at',
        'is_active',
        'sort_order',
        'organization_id',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'title' => 'array',
            'sub' => 'array',
            'body' => 'array',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function scopeVisible(Builder $query): Builder
    {
        return $query->where('is_active', true)
            ->where(fn (Builder $q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn (Builder $q) => $q->whereNull('ends_at')->orWhere('ends_at', '>=', now()))
            ->orderBy('sort_order')
            ->orderByDesc('id');
    }
}
