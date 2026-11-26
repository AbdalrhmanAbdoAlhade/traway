<?php

namespace App\Console\Commands;

use App\Services\Finance\SettlementService;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;

class CloseSettlementWindows extends Command
{
    protected $signature = 'settlements:close {--date= : Treat this date (Y-m-d) as today}';

    protected $description = 'Create settlement periods for the last completed 15-day window';

    public function handle(SettlementService $settlements): int
    {
        $now = $this->option('date')
            ? CarbonImmutable::parse((string) $this->option('date'), config('traway.settlement.timezone', 'UTC'))
            : null;

        $result = $settlements->closeDueWindows($now);

        $this->info("Settlement periods created: {$result['created']}, skipped: {$result['skipped']}.");

        return self::SUCCESS;
    }
}