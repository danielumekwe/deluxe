<?php

namespace App\Contracts;

use App\Services\Communication\Sms\SmsResult;

interface SmsProvider
{
    /** Machine name, e.g. "termii". */
    public function name(): string;

    /** Send one message. $to is E.164 (+234...). Must not throw for provider errors. */
    public function send(string $to, string $message): SmsResult;

    /** Check credentials without sending a message (balance/account lookup). */
    public function testConnection(): SmsResult;
}
