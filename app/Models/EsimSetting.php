<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EsimSetting extends Model
{
    protected $fillable = [
        'provider_name', 'api_key', 'status', 'last_synced_at',
        'countries_available', 'account_balance', 'margin_percent',
    ];

    protected function casts(): array
    {
        return ['last_synced_at' => 'datetime', 'margin_percent' => 'decimal:2'];
    }

    public static function current(): static
    {
        return static::query()->firstOrCreate([], ['status' => 'disconnected']);
    }

    public function isConnected(): bool
    {
        return $this->status === 'connected';
    }
}
