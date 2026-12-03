<?php

namespace App\Contracts;

interface SmsGateway
{
    /** Send a text message. Returns true when the provider accepted it. */
    public function send(string $to, string $message): bool;
}
