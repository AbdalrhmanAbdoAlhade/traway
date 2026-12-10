<?php

namespace App\Models;

use App\Enums\BookingSource;
use App\Enums\HotelBookingStatus;
use App\Models\Concerns\HasBookingQrToken;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class HotelBooking extends Model
{
    use HasFactory, SoftDeletes, HasBookingQrToken;

    protected $fillable = [
        'reference', 'partner_id', 'room_type_id', 'room_id', 'customer_id', 'guest_name',
        'guest_phone', 'adults', 'children', 'check_in', 'check_out', 'nights',
        'total_amount', 'source', 'status', 'arrival_time', 'notes', 'guest_email', 'commission_amount',
    ];

    protected $hidden = [
        'qr_token',
        'qr_token_hash',
    ];

    protected function casts(): array
    {
        return [
            'check_in' => 'date',
            'check_out' => 'date',
            'total_amount' => 'decimal:2',
            'source' => BookingSource::class,
            'status' => HotelBookingStatus::class,
            'commission_amount' => 'decimal:2',
            'qr_token' => 'encrypted',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class);
    }

    /** ملف الفندق (HotelProfile) الخاص بنفس الشريك */
    public function hotel(): HasOne
    {
        return $this->hasOne(HotelProfile::class, 'partner_id', 'partner_id');
    }

    public function roomType(): BelongsTo
    {
        return $this->belongsTo(RoomType::class);
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function overlapsDate(string $date): bool
    {
        return $this->check_in->lessThanOrEqualTo($date)
            && $this->check_out->greaterThan($date)
            && $this->status->occupiesRoom();
    }

    public function scopeStayingOn(Builder $query, string $date): Builder
    {
        return $query->where('check_in', '<=', $date)
            ->where('check_out', '>', $date)
            ->whereIn('status', [
                HotelBookingStatus::Confirmed->value,
                HotelBookingStatus::CheckedIn->value,
            ]);
    }

    public static function generateReference(): string
    {
        do {
            $ref = 'TW-' . random_int(48000, 48999);
        } while (static::where('reference', $ref)->exists());

        return $ref;
    }
}