<?php

namespace App\Models;

use App\Enums\FlightBookingSource;
use App\Enums\FlightBookingStatus;
use App\Enums\FlightTripType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class FlightBooking extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'pnr', 'partner_id', 'customer_id', 'client_name', 'client_phone', 'client_email',
        'origin', 'destination', 'airline', 'flight_date', 'passengers',
        'amount', 'commission_amount', 'status',

        // NDC
        'source', 'provider',
        'ndc_booking_reference', 'airline_pnr', 'gds_pnr', 'provider_order_status',
        'provider_offer_id', 'offer_expires_at',
        'trip_type', 'origin_code', 'destination_code', 'return_date', 'cabin_code', 'refundability',
        'can_be_held', 'hold_expires_at',
        'provider_currency', 'provider_total_amount', 'provider_base_amount',
        'provider_taxes_amount', 'provider_service_charge_amount', 'exchange_rate', 'markup_amount',
        'ticketed_at', 'voided_at', 'failed_at', 'failure_reason',
        'fare_snapshot',
    ];

    /** الـ offer id فيه بيانات session عند المزوّد، ما يظهرش في أي JSON. */
    protected $hidden = ['provider_offer_id'];

    protected function casts(): array
    {
        return [
            'flight_date' => 'date',
            'return_date' => 'date',
            'status' => FlightBookingStatus::class,
            'source' => FlightBookingSource::class,
            'trip_type' => FlightTripType::class,
            'amount' => 'decimal:2',
            'commission_amount' => 'decimal:2',
            'markup_amount' => 'decimal:2',
            'provider_total_amount' => 'decimal:3',
            'provider_base_amount' => 'decimal:3',
            'provider_taxes_amount' => 'decimal:3',
            'provider_service_charge_amount' => 'decimal:3',
            'exchange_rate' => 'decimal:8',
            'can_be_held' => 'boolean',
            'offer_expires_at' => 'datetime',
            'hold_expires_at' => 'datetime',
            'ticketed_at' => 'datetime',
            'voided_at' => 'datetime',
            'failed_at' => 'datetime',
            'fare_snapshot' => 'array',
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

    public function segments(): HasMany
    {
        return $this->hasMany(FlightBookingSegment::class)
            ->orderBy('journey_index')
            ->orderBy('segment_index');
    }

    /**
     * اسمها passengerDetails وليس passengers لأن الجدول فيه عمود passengers (عدد الركاب).
     */
    public function passengerDetails(): HasMany
    {
        return $this->hasMany(FlightBookingPassenger::class)->orderBy('id');
    }

    public function fares(): HasMany
    {
        return $this->hasMany(FlightBookingFare::class);
    }

    public function bundles(): HasMany
    {
        return $this->hasMany(FlightBookingBundle::class)->orderBy('journey_index');
    }

    public function apiCalls(): HasMany
    {
        return $this->hasMany(FlightApiCall::class);
    }

    public function scopeNdc(Builder $query): Builder
    {
        return $query->where('source', FlightBookingSource::Ndc->value);
    }

    public function isNdc(): bool
    {
        return $this->source === FlightBookingSource::Ndc;
    }

    public function isOfferExpired(): bool
    {
        return $this->offer_expires_at !== null && $this->offer_expires_at->isPast();
    }

    public function serviceLabel(): string
    {
        return "طيران · {$this->origin} ← {$this->destination}" . ($this->airline ? " · {$this->airline}" : '');
    }

    public static function generatePnr(): string
    {
        do {
            $pnr = 'TRW' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 3));
        } while (static::where('pnr', $pnr)->exists());

        return $pnr;
    }
}