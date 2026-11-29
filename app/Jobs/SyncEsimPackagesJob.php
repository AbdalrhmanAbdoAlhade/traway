<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SyncEsimPackagesJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public function handle(): void
    {
        $provider = config('services.esim.provider');

        if (! is_string($provider) || trim($provider) === '') {
            Log::warning('eSIM sync skipped: no provider is configured.');

            return;
        }

        // The provider adapter is intentionally absent until a real contract
        // and credentials exist. Never invent catalogue data.
        Log::warning('eSIM sync skipped: provider adapter is not implemented.', [
            'provider' => $provider,
        ]);
    }
}
