<?php

use App\Models\ActivityLog;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Emails and other queued work: the cron runs the scheduler every minute, which empties the queue (shared hosting, no daemon).
Schedule::command('queue:work --stop-when-empty --max-time=50 --tries=3')->everyMinute()->withoutOverlapping();
Schedule::command('payments:reconcile')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('academy:close-sessions')->hourly()->withoutOverlapping();
Schedule::command('referrals:release')->hourly()->withoutOverlapping();
Schedule::command('push:send')->everyMinute()->withoutOverlapping();
Schedule::command('emailing:send')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('loyalty:birthdays')->dailyAt('08:00')->withoutOverlapping();
Schedule::command('projects:remind')->dailyAt('09:00')->withoutOverlapping();
Schedule::command('projects:purge-previews')->dailyAt('03:30')->withoutOverlapping();
Schedule::command('projects:purge-deliveries')->dailyAt('03:45')->withoutOverlapping();
Schedule::command('model:prune', ['--model' => [ActivityLog::class]])->dailyAt('04:00')->withoutOverlapping();
