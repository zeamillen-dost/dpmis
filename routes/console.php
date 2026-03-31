<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// ✅ schedule here (Laravel 12)
// Schedule::command('concepts:sync-councils')->everyTenMinutes();
//Schedule::command('concepts:sync-councils')->everyThreeMinutes();
Schedule::command('concepts:sync-councils')->everyMinute();
