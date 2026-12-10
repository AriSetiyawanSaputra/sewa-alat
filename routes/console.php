<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Daily cPanel Cron Job: `php artisan schedule:run`
Schedule::command('sewa:cek-keterlambatan')
    ->dailyAt('00:05')
    ->withoutOverlapping();
