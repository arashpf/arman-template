<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// V4 automation: abandoned-cart/log cleanup and scheduled backups.
Schedule::command('arman:cleanup')->dailyAt('03:30');
Schedule::command('arman:backup-scheduled --keep=14')->dailyAt('02:00');
Schedule::command('arman:growth-automations')->everyFifteenMinutes();
// V6: admin panel notifications scan, daily health check, loyalty expiry.
Schedule::command('arman:notify-admins')->everyMinute()->withoutOverlapping();
Schedule::command('arman:health')->dailyAt('07:00');
Schedule::command('arman:loyalty-expire')->dailyAt('03:45');
// V7: subscriptions, vendor commission accrual, security digest.
Schedule::command('arman:subscriptions-process')->dailyAt('04:10');
Schedule::command('arman:vendor-accrue')->hourly();
Schedule::command('arman:security-report')->dailyAt('07:30');

// V8: privacy retention cleanup (policy-gated inside the service).
Schedule::call(fn () => \App\Services\Privacy\CustomerDataService::runRetention())->dailyAt('03:55')->name('arman-privacy-retention')->withoutOverlapping();
