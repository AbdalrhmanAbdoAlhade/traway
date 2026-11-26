<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Idempotent: only the last completed window is ever created, and only once per partner.
Schedule::command('settlements:close')
    ->dailyAt('00:30')
    ->timezone(config('traway.settlement.timezone', 'UTC'))
    ->withoutOverlapping();