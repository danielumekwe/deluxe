<?php

namespace App\Services\Communication\Sms\Providers;

use App\Services\Communication\Sms\SmsResult;

/** https://developer.vonage.com/en/api/sms */
class VonageProvider extends HttpProvider
{
    public function name(): string
    {
        return 'vonage';
    }

    public function send(string $to, string $message): SmsResult
    {
        $payload = [
            'api_key' => $this->setting('api_key'),
            'api_secret' => $this->setting('api_secret'),
            'from' => $this->setting('sender_id'),
            'to' => $this->digits($to),
            'text' => $message,
        ];
        if (preg_match('/[^\x00-\x7F]/', $message)) {
            $payload['type'] = 'unicode';
        }

        $res = $this->attempt(fn () => $this->http()->asForm()->post('https://rest.nexmo.com/sms/json', $payload));
        if ($res instanceof SmsResult) {
            return $res;
        }
        if (! $res->successful()) {
            return $this->httpError($res);
        }

        $msg = $res->json('messages.0') ?? [];
        $status = (string) ($msg['status'] ?? '');
        if ($status === '0') {
            return SmsResult::accepted($msg['message-id'] ?? null, 'Accepted by Vonage');
        }

        $error = $msg['error-text'] ?? 'unknown error';

        return $status === '1' // throttled
            ? SmsResult::failed("Vonage throttled the request: {$error}", true)
            : SmsResult::rejected("Rejected by Vonage (status {$status}): {$error}");
    }

    public function testConnection(): SmsResult
    {
        $res = $this->attempt(fn () => $this->http()->get('https://rest.nexmo.com/account/get-balance', [
            'api_key' => $this->setting('api_key'),
            'api_secret' => $this->setting('api_secret'),
        ]));
        if ($res instanceof SmsResult) {
            return $res;
        }
        if ($res->successful() && $res->json('value') !== null) {
            return SmsResult::accepted(null, 'Connected to Vonage. Balance: €'.round((float) $res->json('value'), 2));
        }

        return $this->httpError($res);
    }
}
