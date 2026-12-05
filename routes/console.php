<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('payments:reconcile')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('projects:remind')->dailyAt('09:00')->withoutOverlapping();
Schedule::command('projects:purge-previews')->dailyAt('03:30')->withoutOverlapping();
Schedule::command('projects:purge-deliveries')->dailyAt('03:45')->withoutOverlapping();
