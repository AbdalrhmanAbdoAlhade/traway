<?php

namespace App\Models;

use App\Enums\FavoriteType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * مفضّلة العميل (polymorphic).
 *
 * favoritable_type : App\Models\Trip | App\Models\HotelProfile | App\Models\VisaCountry
 * favorite_type    : trip | hotel | visa_country | destination
 *
 * لا توجد soft deletes لأن العميل يضيف/يحذف مباشرة.
 */
class Favorite extends Model
{
    protected $fillable = [
        'customer_id',
        'favoritable_type', 'favoritable_id',
        'favorite_type',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'favorite_type' => FavoriteType::class,
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function favoritable(): MorphTo
    {
        return $this->morphTo();
    }
}
