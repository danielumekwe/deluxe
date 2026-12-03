<?php

namespace App\Support;

/** Normalise phone numbers to E.164 (+2348012345678). */
class PhoneNumber
{
    /**
     * @param  string  $countryCode  default calling code without "+", e.g. "234"
     * @return string|null E.164 number, or null when it cannot be a valid number
     */
    public static function normalize(?string $input, string $countryCode = '234'): ?string
    {
        $raw = trim((string) $input);
        if ($raw === '' || preg_match('/[^0-9+\s().\-\/]/', $raw)) {
            return null; // letters or other junk
        }

        $digits = preg_replace('/\D/', '', $raw);
        $countryCode = preg_replace('/\D/', '', $countryCode) ?: '234';

        $number = match (true) {
            str_starts_with($raw, '+') => $digits,
            str_starts_with($digits, '00') => substr($digits, 2),
            str_starts_with($digits, $countryCode) && strlen($digits) > 10 => $digits,
            str_starts_with($digits, '0') && strlen(ltrim($digits, '0')) >= 7 => $countryCode.ltrim($digits, '0'),
            strlen($digits) >= 7 && strlen($digits) <= 10 => $countryCode.$digits,
            strlen($digits) < 7 => '',
            default => $digits,
        };

        return preg_match('/^[1-9]\d{7,14}$/', $number) ? '+'.$number : null;
    }

    public static function isValid(?string $input, string $countryCode = '234'): bool
    {
        return static::normalize($input, $countryCode) !== null;
    }

    /** Digits only, as wa.me and some SMS APIs expect. */
    public static function digits(string $e164): string
    {
        return ltrim($e164, '+');
    }
}
