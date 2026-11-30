<?php

namespace App\Models;

use App\Enums\RoomRateStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RoomRate extends Model
{
    protected $fillable = ['room_type_id', 'date', 'price', 'status'];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'price' => 'decimal:2',
            'status' => RoomRateStatus::class,
        ];
    }

    public function roomType(): BelongsTo
    {
        return $this->belongsTo(RoomType::class);
    }

    public function isClosed(): bool
    {
        return $this->status === RoomRateStatus::Closed;
    }
}
