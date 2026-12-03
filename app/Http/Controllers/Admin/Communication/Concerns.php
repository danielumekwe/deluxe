<?php

namespace App\Http\Controllers\Admin\Communication;

use App\Models\Setting;

trait Concerns
{
    /** Record the result of a connection/test run for a section prefix (mail, sms). */
    protected function recordTest(string $prefix, bool $ok, string $message): void
    {
        $values = [
            $prefix.'_last_test_at' => now()->toIso8601String(),
            $prefix.'_last_test_ok' => $ok ? '1' : '0',
            $prefix.'_last_test_message' => mb_strimwidth($message, 0, 500, '…'),
        ];
        if ($ok) {
            $values[$prefix.'_last_success_at'] = now()->toIso8601String();
        }
        Setting::set($values);
    }

    /** Secrets from the request: blank keeps, "clear_x" removes. */
    protected function secretsFrom(array $map): array
    {
        $out = [];
        foreach ($map as $input => $key) {
            if (request()->boolean('clear_'.$input)) {
                Setting::setSecret($key, null);
                $out[$key] = null;

                continue;
            }
            $out[$key] = request()->filled($input) ? (string) request()->input($input) : null;
        }

        return $out;
    }
}
