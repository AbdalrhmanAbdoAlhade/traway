<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VisaApplicationMessage extends Model
{
    public const SENDER_COMPANY = 'company';

    public const SENDER_CUSTOMER = 'customer';

    public const SENDER_PLATFORM = 'platform';

    protected $fillable = [
        'visa_application_id',
        'sender_id',
        'sender_type',
        'body',
        'read_at',
    ];

    protected function casts(): array
    {
        return [
            'read_at' => 'datetime',
        ];
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(VisaApplication::class, 'visa_application_id');
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }
}
