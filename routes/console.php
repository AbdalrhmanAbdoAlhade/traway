<?php

use App\Jobs\ExpireFlightOffersJob;
use App\Jobs\GenerateSettlementsJob;
use App\Jobs\NotifyExpiringDocumentsJob;
use App\Jobs\ProcessAccountDeletionsJob;
use App\Jobs\ReleaseUnpaidBookingsJob;
use App\Jobs\SyncEsimPackagesJob;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
|--------------------------------------------------------------------------
| Scheduled jobs
|--------------------------------------------------------------------------
|
| The equivalent console commands remain available for manual operations, but
| the schedule uses jobs so retries, failure visibility and queue monitoring are
| consistent. A queue worker must be running in staging/production.
|
*/

Schedule::job(new GenerateSettlementsJob)
    ->twiceMonthly(1, 16, '02:00')
    ->timezone(config('traway.settlement.timezone', 'UTC'))
    ->withoutOverlapping();

Schedule::job(new ReleaseUnpaidBookingsJob)
    ->everyFiveMinutes()
    ->withoutOverlapping();

Schedule::job(new ExpireFlightOffersJob)
    ->everyFifteenMinutes()
    ->withoutOverlapping();

Schedule::job(new SyncEsimPackagesJob)
    ->hourly()
    ->withoutOverlapping();

Schedule::job(new NotifyExpiringDocumentsJob)
    ->dailyAt('03:00')
    ->timezone(config('traway.settlement.timezone', 'UTC'))
    ->withoutOverlapping();

// DEC-09: anonymize accounts after the 7-day grace period.
Schedule::job(new ProcessAccountDeletionsJob)
    ->dailyAt('02:15')
    ->timezone(config('traway.settlement.timezone', 'UTC'))
    ->withoutOverlapping();
