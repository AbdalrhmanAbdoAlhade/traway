<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrganizationService extends Model
{
    public const TOURS = 'tours';

    public const VISA_PROCESSING = 'visa_processing';

    public const HOTEL_PACKAGES = 'hotel_packages';

    public const ALL = [
        self::TOURS,
        self::VISA_PROCESSING,
        self::HOTEL_PACKAGES,
    ];

    protected $fillable = [
        'organization_id',
        'service',
    ];

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }
}
