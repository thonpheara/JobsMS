<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Automated Full System Backup (MySQL Database + Storage & Application Files)
Schedule::command('backup:run')
    ->dailyAt('01:00')
    ->timezone(config('app.timezone', 'Asia/Phnom_Penh'))
    ->withoutOverlapping()
    ->onOneServer();

// Enforce 30-day backup retention policy
Schedule::command('backup:clean')
    ->dailyAt('01:30')
    ->timezone(config('app.timezone', 'Asia/Phnom_Penh'))
    ->withoutOverlapping()
    ->onOneServer();
