<?php

namespace App\Models;

use App\Enums\BookingStatus;
use App\Models\Concerns\HasBookingQrToken;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Booking extends Model
{
    use HasFactory, SoftDeletes, HasBookingQrToken;

    protected $fillable = [
        'reference', 'partner_id', 'trip_id', 'departure_id', 'customer_id', 'client_name',
        'client_phone', 'client_email', 'adults', 'children', 'total_amount',
        'status', 'notes', 'commission_amount',
    ];

    protected $hidden = [
        'qr_token',
        'qr_token_hash',
    ];

    protected function casts(): array
    {
        return [
            'status' => BookingStatus::class,
            'total_amount' => 'decimal:2',
            'commission_amount' => 'decimal:2',
            'qr_token' => 'encrypted',
        ];
    }

    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function trip(): BelongsTo
    {
        return $this->belongsTo(Trip::class);
    }

    public function departure(): BelongsTo
    {
        return $this->belongsTo(TripDeparture::class, 'departure_id');
    }

    public function isConfirmed(): bool
    {
        return $this->status === BookingStatus::Confirmed;
    }

    public static function generateReference(): string
    {
        do {
            $ref = 'TR-' . random_int(10000, 99999);
        } while (static::where('reference', $ref)->exists());

        return $ref;
    }
}
