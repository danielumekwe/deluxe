<?php

namespace App\Services\Communication\Sms\Providers;

use App\Services\Communication\Sms\SmsResult;
use App\Support\SafeUrl;
use Illuminate\Support\Arr;

/** Any HTTP SMS API, configured from the dashboard. */
class CustomHttpProvider extends HttpProvider
{
    public const DEFAULT_BODY = '{"to": "{to}", "message": "{message}", "sender": "{sender}"}';

    public function name(): string
    {
        return 'custom';
    }

    /** Build the request payload from the JSON body template. Placeholders: {to} {to_digits} {message} {sender}. */
    public static function buildPayload(string $template, string $to, string $message, string $sender): ?array
    {
        $values = ['{to}' => $to, '{to_digits}' => ltrim($to, '+'), '{message}' => $message, '{sender}' => $sender];
        // JSON-escape each value so quotes/newlines in the message cannot break the structure.
        $escaped = array_map(fn ($v) => substr(json_encode($v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 1, -1), $values);
        $decoded = json_decode(strtr($template, $escaped), true);

        return is_array($decoded) ? $decoded : null;
    }

    public function send(string $to, string $message): SmsResult
    {
        $url = (string) $this->setting('endpoint');
        if ($problem = SafeUrl::problem($url)) {
            return SmsResult::rejected('Endpoint blocked: '.$problem);
        }

        $payload = static::buildPayload($this->setting('body') ?: self::DEFAULT_BODY, $to, $message, (string) $this->setting('sender_id'));
        if ($payload === null) {
            return SmsResult::rejected('The request body template is not valid JSON.');
        }

        $method = strtoupper($this->setting('method') ?: 'POST');
        $format = $this->setting('body_format') ?: 'json';

        $res = $this->attempt(function () use ($url, $payload, $method, $format) {
            $req = $this->authorised();
            if ($method === 'GET' || $format === 'query') {
                return $req->send($method, $url, ['query' => $payload]);
            }

            return $format === 'form' ? $req->asForm()->send($method, $url, ['form_params' => $payload]) : $req->send($method, $url, ['json' => $payload]);
        });
        if ($res instanceof SmsResult) {
            return $res;
        }
        if (! $res->successful()) {
            return $this->httpError($res);
        }

        $json = $res->json() ?? [];
        $path = $this->setting('success_path');
        if ($path) {
            $actual = (string) Arr::get($json, $path);
            $expected = array_map('trim', explode(',', (string) $this->setting('success_value')));
            if (! in_array($actual, $expected, true)) {
                return SmsResult::rejected("Response field \"{$path}\" was \"{$actual}\". ".$this->summary($res));
            }
        }

        $idPath = $this->setting('message_id_path');

        return SmsResult::accepted($idPath ? (string) Arr::get($json, $idPath) ?: null : null, 'Accepted (HTTP '.$res->status().')');
    }

    public function testConnection(): SmsResult
    {
        $url = (string) $this->setting('endpoint');
        if ($problem = SafeUrl::problem($url)) {
            return SmsResult::rejected('Endpoint blocked: '.$problem);
        }
        $res = $this->attempt(fn () => $this->authorised()->send('HEAD', $url));
        if ($res instanceof SmsResult) {
            return $res;
        }

        // Without a standard "check" endpoint we can only confirm the server answers and accepts the credentials.
        if (in_array($res->status(), [401, 403], true)) {
            return SmsResult::rejected('The endpoint answered but refused the credentials (HTTP '.$res->status().').');
        }

        return SmsResult::accepted(null, 'Endpoint reachable (HTTP '.$res->status().'). Send a test SMS to confirm messages are accepted.');
    }

    protected function authorised()
    {
        $req = $this->http();
        $key = (string) $this->setting('api_key');

        $req = match ($this->setting('auth_type')) {
            'bearer' => $req->withToken($key),
            'header' => $req->withHeaders([$this->setting('auth_header') ?: 'X-API-Key' => $key]),
            'query' => $req->withQueryParameters([$this->setting('auth_header') ?: 'api_key' => $key]),
            'basic' => $req->withBasicAuth((string) $this->setting('auth_header'), $key),
            default => $req,
        };

        return $req->withHeaders(static::parseHeaders((string) $this->setting('headers')));
    }

    /** "Name: value" per line. Host and auth-related headers are ignored. */
    public static function parseHeaders(string $text): array
    {
        $headers = [];
        foreach (preg_split('/\r?\n/', $text) as $line) {
            if (! str_contains($line, ':')) {
                continue;
            }
            [$name, $value] = array_map('trim', explode(':', $line, 2));
            if (preg_match('/^[A-Za-z0-9-]{1,60}$/', $name) && ! in_array(strtolower($name), ['host', 'content-length'], true)) {
                $headers[$name] = mb_substr(str_replace(["\r", "\n", "\0"], '', $value), 0, 500);
            }
        }

        return $headers;
    }
}
