<?php

namespace Tests\Concerns;

use App\Models\Setting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;

/** Turns on email + SMS with fake transports. No real email or SMS is ever sent from tests. */
trait ConfiguresMessaging
{
    /** Override to simulate other Termii answers: fn () => Http::response(...) or throw. */
    protected ?\Closure $termiiReply = null;

    protected function enableMessaging(): void
    {
        Mail::fake();
        Http::preventStrayRequests();
        Http::fake(['v3.api.termii.com/*' => fn ($request) => $this->termiiReply
            ? ($this->termiiReply)($request)
            : Http::response(['message_id' => 'tm-123', 'message' => 'Successfully Sent'])]);

        Setting::set([
            'mail_enabled' => '1', 'mail_driver' => 'smtp', 'mail_host' => 'smtp.example.com', 'mail_port' => '587',
            'mail_encryption' => 'tls', 'mail_from_address' => 'noreply@example.com',
            'sms_enabled' => '1', 'sms_provider' => 'termii', 'sms_termii_sender_id' => 'Delix',
        ]);
        Setting::setSecret('sms_termii_api_key', 'TLtestkey123456');
    }
}
