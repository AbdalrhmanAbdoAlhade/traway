<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Customer extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name',
        'email',
        'phone',
        'passport_number',
        'nationality',
        'status',
        'deletion_requested_at',
        'bookings_count',
        'total_spent',
        'last_activity_at',
    ];

    protected function casts(): array
    {
        return [
            'total_spent' => 'decimal:2',
            'bookings_count' => 'integer',
            'deletion_requested_at' => 'datetime',
            'last_activity_at' => 'datetime',
        ];
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'client_email', 'email');
    }

    public function visaRequests(): HasMany
    {
        return $this->hasMany(VisaRequest::class, 'client_email', 'email');
    }

    public function hotelBookings(): HasMany
    {
        return $this->hasMany(HotelBooking::class, 'guest_email', 'email');
    }

    public function flightBookings(): HasMany
    {
        return $this->hasMany(FlightBooking::class, 'client_email', 'email');
    }

    public function esimOrders(): HasMany
    {
        return $this->hasMany(EsimOrder::class, 'client_email', 'email');
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function requestedDeletion(): bool
    {
        return $this->status === 'deletion_requested';
    }

    /** إعادة احتساب الإحصائيات من كل خدمات المنصة */
    public function recalculate(): self
    {
        $this->bookings_count = $this->bookings()->count()
            + $this->hotelBookings()->count()
            + $this->flightBookings()->count()
            + $this->visaRequests()->count()
            + $this->esimOrders()->count();

        $this->total_spent = round(
            (float) $this->bookings()->where('status', 'confirmed')->sum('total_amount')
            + (float) $this->hotelBookings()->whereIn('status', ['confirmed', 'checked_in', 'checked_out'])->sum('total_amount')
            + (float) $this->flightBookings()->whereNotIn('status', ['cancelled', 'refunded'])->sum('amount')
            + (float) $this->visaRequests()->sum('amount')
            + (float) $this->esimOrders()->whereNotIn('status', ['refunded'])->sum('amount'),
            2
        );

        $latest = collect([
            $this->bookings()->max('created_at'),
            $this->hotelBookings()->max('created_at'),
            $this->flightBookings()->max('created_at'),
            $this->visaRequests()->max('created_at'),
            $this->esimOrders()->max('created_at'),
        ])->filter()->max();

        $this->last_activity_at = $latest;
        $this->save();

        return $this->fresh();
    }
}
