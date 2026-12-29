<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

use Illuminate\Support\Facades\Schedule;

/*
 * Demo sandbox housekeeping. Nothing else in this application is scheduled, so
 * the scheduler itself must be running for demos to be cleaned up:
 *   local  : php artisan schedule:work
 *   server : * * * * * cd /path && php artisan schedule:run >> /dev/null 2>&1
 */
Schedule::command('demo:purge')
    ->everyFiveMinutes()
    ->withoutOverlapping()
    ->runInBackground();

/*
 * Pregnancy follow-up (women's clinics): reminders doctors scheduled for their
 * patients go out as they fall due, and each followed patient is told when her
 * pregnancy enters a new month. Both also run against the demo database.
 */
Schedule::command('clinic:send-patient-reminders')
    ->everyFiveMinutes()
    ->withoutOverlapping()
    ->runInBackground();

Schedule::command('pregnancy:month-notifications')
    ->dailyAt('10:00')
    ->withoutOverlapping();

// Turn due recurring-expense templates into real expenses once a day.
Schedule::command('expenses:generate-recurring')
    ->dailyAt('00:30')
    ->withoutOverlapping();

// Close medicine requests nobody has touched for config('app.request_expiry_days').
Schedule::command('requests:expire')
    ->dailyAt('03:00')
    ->withoutOverlapping();

// Orders nobody took, cash not handed over, offers the patient has not opened.
Schedule::command('orders:remind')
    ->everyFifteenMinutes()
    ->timezone('Africa/Cairo')
    ->between('08:00', '22:00')
    ->withoutOverlapping();
