<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Shared-hosting friendly: one cron entry (`* * * * * php artisan schedule:run`) runs everything.
// Sends queued notification email/SMS without a permanent queue worker or Supervisor.
Schedule::command('queue:work --stop-when-empty --tries=4 --max-time=50')->everyMinute()->withoutOverlapping()->runInBackground();

// Live chat retention.
Schedule::command('chat:prune')->daily();

// License check-in. Hourly attempt; Licensing::checkDue() limits real calls to about one a day
// (and one retry every 6 hours while the license server can't be reached).
Schedule::command('license:check')->hourly()->withoutOverlapping();

// Demo sites only (DEMO_MODE=true and prepared with `demo:reset --init`): fresh demo data every night.
if (config('demo.enabled')) {
    Schedule::command('demo:reset --force')->dailyAt(config('demo.reset_at'))->withoutOverlapping();
}
