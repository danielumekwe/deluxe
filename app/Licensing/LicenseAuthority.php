<?php

namespace App\Licensing;

/**
 * Where this copy of Delix gets its license from, and the key it trusts.
 *
 * scripts/build-release.sh rewrites the three constants for every release, and the release
 * build is encoded, so buyers cannot change them. Only the public key is here: it can check
 * a license token but never create one. The private key stays in the vendor's License Manager.
 */
final class LicenseAuthority
{
    public const SERVER_URL = 'http://127.0.0.1:8002';

    public const PUBLIC_KEY = 'udsMI5v4AxC6tlciMTkJZlFpeIi/qjYZCcder8+UI4U=';

    /** false in the source tree: local dev hosts need no license. true in release builds. */
    public const RELEASE = false;

    public function __construct(
        public readonly string $serverUrl = self::SERVER_URL,
        public readonly string $publicKey = self::PUBLIC_KEY,
        public readonly bool $release = self::RELEASE,
    ) {}

    /** Release builds ignore container overrides, so a plugin or provider cannot swap the key. */
    public static function resolve(): self
    {
        if (! self::RELEASE && app()->bound(self::class)) {
            return app(self::class);
        }

        return new self;
    }
}
