<?php

namespace App\Services\Communication\Sms\Providers;

use App\Contracts\SmsProvider;
use App\Models\Setting;
use App\Services\Communication\Sms\SmsResult;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Throwable;

/** Shared HTTP handling: timeouts, rate limits, error classification and credential scrubbing. */
abstract class HttpProvider implements SmsProvider
{
    protected function setting(string $field): ?string
    {
        $key = 'sms_'.$this->name().'_'.$field;

        return in_array($key, Setting::SECRET_KEYS, true) ? Setting::secret($key) : (Setting::get($key) ?: null);
    }

    protected function http(): PendingRequest
    {
        $timeout = max(5, min(60, (int) Setting::get('sms_timeout', 15)));

        return Http::timeout($timeout)->connectTimeout(min($timeout, 10))->withoutRedirecting()->acceptJson();
    }

    /** Run a request, turning transport errors into a result instead of an exception. */
    protected function attempt(callable $request): Response|SmsResult
    {
        try {
            return $request();
        } catch (ConnectionException $e) {
            return SmsResult::failed('Could not reach the provider (timeout or connection error). It will be retried.', true);
        } catch (Throwable $e) {
            return SmsResult::failed('Request error: '.$this->scrub($e->getMessage()), true);
        }
    }

    /** Classify a non-success HTTP response. */
    protected function httpError(Response $response, ?string $providerMessage = null): SmsResult
    {
        $status = $response->status();
        $detail = $providerMessage ?: $this->summary($response);

        return match (true) {
            $status === 429 => SmsResult::failed("Rate limited by provider (HTTP 429). {$detail}", true),
            $status >= 500 => SmsResult::failed("Provider error (HTTP {$status}). {$detail}", true),
            in_array($status, [401, 403], true) => SmsResult::rejected("Authentication failed (HTTP {$status}). Check the credentials. {$detail}"),
            default => SmsResult::rejected("Rejected (HTTP {$status}). {$detail}"),
        };
    }

    /** Short, credential-free description of a response body. */
    protected function summary(Response $response): string
    {
        $json = $response->json();
        $text = is_array($json) ? json_encode($this->redact($json), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : strip_tags((string) $response->body());

        return mb_strimwidth($this->scrub(trim((string) $text)), 0, 300, '…');
    }

    /** Remove fields that commonly echo credentials or personal data. */
    protected function redact(array $data): array
    {
        foreach ($data as $k => $v) {
            if (is_string($k) && preg_match('/key|secret|token|password|auth|sid/i', $k) && ! preg_match('/message.?id|sid$/i', $k)) {
                $data[$k] = '[redacted]';
            } elseif (is_array($v)) {
                $data[$k] = $this->redact($v);
            }
        }

        return $data;
    }

    protected function scrub(string $text): string
    {
        foreach (Setting::SECRET_KEYS as $key) {
            $secret = Setting::secret($key);
            if ($secret && strlen($secret) >= 4) {
                $text = str_replace($secret, '[redacted]', $text);
            }
        }

        return $text;
    }

    protected function digits(string $e164): string
    {
        return ltrim($e164, '+');
    }
}
