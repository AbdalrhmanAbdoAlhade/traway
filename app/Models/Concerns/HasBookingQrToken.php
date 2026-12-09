<?php

namespace App\Models\Concerns;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

trait HasBookingQrToken
{
    public static function bootHasBookingQrToken(): void
    {
        static::creating(function ($model) {
            if (! $model->qr_token || ! $model->qr_token_hash) {
                $token = Str::random(64);

                $model->qr_token = $token;
                $model->qr_token_hash = hash('sha256', $token);
            }
        });
    }

    public function ensureQrToken(): string
    {
        if ($this->qr_token && $this->qr_token_hash) {
            return $this->qr_token;
        }

        return DB::transaction(function () {
            $booking = static::query()
                ->whereKey($this->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (! $booking->qr_token || ! $booking->qr_token_hash) {
                $token = Str::random(64);

                $booking->forceFill([
                    'qr_token' => $token,
                    'qr_token_hash' => hash('sha256', $token),
                ])->save();
            }

            $this->refresh();

            return $this->qr_token;
        }, 3);
    }
}
