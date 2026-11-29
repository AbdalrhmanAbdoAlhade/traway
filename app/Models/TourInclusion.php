<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TourInclusion extends Model
{
    use HasTranslations;

    protected $fillable = [
        'tour_id',
        'label',
        'is_included',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'label' => 'array',
            'is_included' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function tour(): BelongsTo
    {
        return $this->belongsTo(Tour::class);
    }
}
