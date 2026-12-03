<?php

namespace App\Services\Communication\Sms;

/**
 * Outcome of a provider call. "accepted" means the provider took the message;
 * it is not proof of delivery to the handset.
 */
final class SmsResult
{
    public function __construct(
        public readonly string $status,          // accepted | rejected | failed
        public readonly ?string $messageId = null,
        public readonly string $summary = '',     // short, credential-free description of the response
        public readonly bool $retryable = false,  // timeouts, rate limits, 5xx
    ) {}

    public static function accepted(?string $id, string $summary = 'Accepted by provider'): self
    {
        return new self('accepted', $id, $summary);
    }

    public static function rejected(string $summary): self
    {
        return new self('rejected', null, $summary);
    }

    public static function failed(string $summary, bool $retryable = true): self
    {
        return new self('failed', null, $summary, $retryable);
    }

    public function ok(): bool
    {
        return $this->status === 'accepted';
    }
}
