<?php

namespace App\Licensing;

use Carbon\CarbonImmutable;

/** What this installation may do right now. Built by Licensing::state(). */
final class LicenseState
{
    /** Fully usable states. */
    public const USABLE = ['exempt', 'active', 'grace'];

    /** Usable for reading only: viewing works, changes are blocked. */
    public const READ_ONLY = ['expired', 'offline'];

    public function __construct(
        public readonly string $status,   // exempt | unlicensed | active | grace | expired | offline | locked | no_database
        public readonly string $reason = '',
        public readonly array $payload = [],
    ) {}

    public function usable(): bool
    {
        return in_array($this->status, self::USABLE, true);
    }

    public function readOnly(): bool
    {
        return in_array($this->status, self::READ_ONLY, true);
    }

    /** Has a verified token for this domain (even if expired or locked). */
    public function licensed(): bool
    {
        return $this->payload !== [];
    }

    public function exempt(): bool
    {
        return $this->status === 'exempt';
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->payload[$key] ?? $default;
    }

    public function date(string $key): ?CarbonImmutable
    {
        return isset($this->payload[$key]) ? CarbonImmutable::parse($this->payload[$key]) : null;
    }

    /** Message for the banner / install page. */
    public function message(): string
    {
        return $this->reason;
    }
}
