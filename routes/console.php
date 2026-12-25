<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::call(fn () => Cache::put('cms.scheduler.last_heartbeat', now()->toIso8601String(), now()->addMinutes(5)))
    ->everyMinute()
    ->name('cms-scheduler-heartbeat')
    ->withoutOverlapping();

Schedule::command('cms:backup:create')
    ->dailyAt(config('cms-backups.schedule_at', '02:00'))
    ->withoutOverlapping();

Schedule::command('commercial:renewal-invoices --days=7')
    ->dailyAt('08:30')
    ->withoutOverlapping()
    ->onOneServer();

Schedule::command('commercial:renewal-reminders --days=7')
    ->dailyAt('09:00')
    ->withoutOverlapping()
    ->onOneServer();

Schedule::command('commercial:subscriptions:expire')
    ->dailyAt('00:15')
    ->withoutOverlapping()
    ->onOneServer();
