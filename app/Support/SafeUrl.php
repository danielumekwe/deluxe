<?php

namespace App\Support;

/** Guards outbound requests to admin-supplied URLs against SSRF (internal network access). */
class SafeUrl
{
    /** @return string|null  reason the URL is unsafe, or null when it is safe */
    public static function problem(string $url): ?string
    {
        $parts = parse_url($url);
        if (! $parts || ! isset($parts['scheme'], $parts['host'])) {
            return 'Enter a full URL, e.g. https://api.example.com/sms/send.';
        }
        if (! in_array(strtolower($parts['scheme']), ['https', 'http'], true)) {
            return 'Only http and https URLs are allowed.';
        }
        if (isset($parts['user']) || isset($parts['pass'])) {
            return 'Put credentials in the authentication fields, not in the URL.';
        }
        if (isset($parts['port']) && ! in_array((int) $parts['port'], [80, 443, 8080, 8443], true)) {
            return 'Only ports 80, 443, 8080 and 8443 are allowed.';
        }

        $host = trim($parts['host'], '[]');
        if (in_array(strtolower($host), ['localhost', 'metadata.google.internal'], true) || str_ends_with(strtolower($host), '.local') || str_ends_with(strtolower($host), '.internal')) {
            return 'Internal host names are not allowed.';
        }

        $ips = filter_var($host, FILTER_VALIDATE_IP) ? [$host] : static::resolve($host);
        if ($ips === []) {
            return 'The host name could not be resolved.';
        }
        foreach ($ips as $ip) {
            if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                return 'The URL points to a private or reserved network address.';
            }
        }

        return null;
    }

    /** @return list<string> */
    protected static function resolve(string $host): array
    {
        $ips = @gethostbynamel($host) ?: [];
        foreach (@dns_get_record($host, DNS_AAAA) ?: [] as $r) {
            if (! empty($r['ipv6'])) {
                $ips[] = $r['ipv6'];
            }
        }

        return $ips;
    }
}
