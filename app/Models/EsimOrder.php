<?php

namespace App\Models;

use App\Enums\EsimOrderStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EsimOrder extends Model
{
    protected $fillable = ['reference', 'esim_package_id', 'client_name', 'amount', 'commission_amount', 'client_email', 'status'];

    protected function casts(): array
    {
        return ['status' => EsimOrderStatus::class, 'amount' => 'decimal:2', 'commission_amount' => 'decimal:2'];
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(EsimPackage::class, 'esim_package_id');
    }

    public function serviceLabel(): string
    {
        return "eSIM · {$this->package->data_amount} {$this->package->country}";
    }
}
