<?php

namespace App\Jobs;

use App\Services\User\AccountDeletionService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ProcessAccountDeletionsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public function handle(AccountDeletionService $deletions): void
    {
        $done = $deletions->anonymizeDue(100);

        Log::info('Account deletion requests anonymized', ['count' => $done]);
    }
}
