<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PartnerRequestDocument extends Model
{
    protected $fillable = ['partner_request_id', 'type', 'file_path', 'original_name'];

    public function partnerRequest(): BelongsTo
    {
        return $this->belongsTo(PartnerRequest::class);
    }
}
