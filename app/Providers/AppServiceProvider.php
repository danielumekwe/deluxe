<?php

namespace App\Providers;

use App\Models\NotificationTemplate;
use App\Services\Communication\MailSettings;
use App\Services\Communication\Notifications\NotificationEvents;
use App\Services\Communication\Sms\SmsManager;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(SmsManager::class);
    }

    public function boot(): void
    {
        Paginator::defaultView('pagination::tailwind');

        // Templates are addressed by event key and created from defaults on first use.
        Route::bind('template', fn (string $event) => NotificationEvents::exists($event) ? NotificationTemplate::forEvent($event) : abort(404));

        // Live chat abuse limits (per IP, and per conversation token where there is one).
        RateLimiter::for('chat-start', fn (Request $r) => [Limit::perMinute(3)->by('chat-start:'.$r->ip()), Limit::perHour(15)->by('chat-start-h:'.$r->ip())]);
        RateLimiter::for('chat-send', fn (Request $r) => [Limit::perMinute(12)->by('chat-send:'.sha1((string) $r->header('X-Chat-Token'))), Limit::perMinute(30)->by('chat-send-ip:'.$r->ip())]);
        RateLimiter::for('chat-poll', fn (Request $r) => Limit::perMinute(40)->by('chat-poll:'.$r->ip().sha1((string) $r->header('X-Chat-Token'))));

        // Email settings come from the dashboard, not .env. Apply them whenever the mailer is built
        // (also inside queue workers, so changes take effect without a restart).
        $this->app->resolving('mail.manager', function () {
            try {
                MailSettings::applyConfig();
            } catch (\Throwable) {
                // Database not ready yet (fresh install): keep the default mail config.
            }
        });
    }
}
