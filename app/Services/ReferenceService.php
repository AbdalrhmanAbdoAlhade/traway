<?php

namespace App\Services;

use App\Models\ReferenceCounter;
use Illuminate\Support\Facades\DB;

class ReferenceService
{
    public function next(string $prefix, int $start = 48000): string
    {
        return DB::transaction(function () use ($prefix, $start) {
            $counter = ReferenceCounter::query()
                ->where('key', $prefix)
                ->lockForUpdate()
                ->first() ?? ReferenceCounter::create(['key' => $prefix, 'value' => $start - 1]);

            $counter->increment('value');

            return $prefix . '-' . $counter->fresh()->value;
        });
    }
}
