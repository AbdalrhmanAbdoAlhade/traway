<?php

namespace App\Console\Commands;

use App\Services\User\AccountDeletionService;
use Illuminate\Console\Command;

class ProcessAccountDeletions extends Command
{
    protected $signature = 'accounts:purge-deletions {--limit=100 : Maximum requests per run}';

    protected $description = 'Anonymize accounts whose deletion grace period has ended';

    public function handle(AccountDeletionService $deletions): int
    {
        $done = $deletions->anonymizeDue(max(1, (int) $this->option('limit')));

        $this->info("Accounts anonymized: {$done}.");

        return self::SUCCESS;
    }
}
