<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;

class LegalPage extends Model
{
    use HasTranslations;

    public const SLUG_TERMS = 'terms';

    public const SLUG_PRIVACY = 'privacy';

    protected $fillable = [
        'slug',
        'title',
        'sections',
        'version',
        'effective_at',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'title' => 'array',
            'sections' => 'array',
            'effective_at' => 'datetime',
        ];
    }
}
