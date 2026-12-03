<?php

namespace App\Services;

use App\Contracts\SmsGateway;
use Illuminate\Support\Facades\Log;

/**
 * Default gateway: writes messages to the application log.
 * Bind a real provider (Twilio, Termii, Africa's Talking...) to SmsGateway in AppServiceProvider.
 */
class LogSmsGateway implements SmsGateway
{
    public function send(string $to, string $message): bool
    {
        Log::info("[SMS to {$to}] {$message}");

        return true;
    }
}
