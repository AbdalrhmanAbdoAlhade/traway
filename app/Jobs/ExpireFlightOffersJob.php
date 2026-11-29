<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class ExpireFlightOffersJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public function handle(): void
    {
        if (! Schema::hasTable('flight_offers_cache')) {
            return;
        }

        $deleted = DB::table('flight_offers_cache')
            ->where('expires_at', '<=', now())
            ->delete();

        if ($deleted > 0) {
            Log::info('Expired flight offers removed', ['count' => $deleted]);
        }
    }
}
