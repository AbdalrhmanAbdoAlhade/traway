<?php

namespace App\Models;

use App\Enums\PartnerType;
use App\Enums\RequestStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PartnerRequest extends Model
{
    protected $fillable = [
        'request_number',
        'type',
        'business_name',
        'city',
        'contact_name',
        'phone',
        'email',
        'status',
        'rejection_reason',
        'partner_id',
        'reviewed_by',
        'reviewed_at',
        'accepted_terms_at',
    ];

    protected function casts(): array
    {
        return [
            'type' => PartnerType::class,
            'status' => RequestStatus::class,
            'reviewed_at' => 'datetime',
            'accepted_terms_at' => 'datetime',
        ];
    }

    public function documents(): HasMany
    {
        return $this->hasMany(PartnerRequestDocument::class);
    }

    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function isPending(): bool
    {
        return $this->status === RequestStatus::Pending;
    }
}
