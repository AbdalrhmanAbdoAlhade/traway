<?php

namespace App\Models;

use App\Enums\FlightBookingStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class FlightBooking extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'pnr', 'partner_id', 'client_name', 'client_phone', 'origin', 'destination',
        'airline', 'flight_date', 'passengers', 'amount', 'commission_amount', 'status', 'client_email', 
    ];

    protected function casts(): array
    {
        return [
            'flight_date' => 'date',
            'status' => FlightBookingStatus::class,
            'amount' => 'decimal:2',
            'commission_amount' => 'decimal:2',
        ];
    }

    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class);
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
