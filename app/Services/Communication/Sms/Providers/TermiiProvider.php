<?php

namespace App\Services\Communication\Sms\Providers;

use App\Services\Communication\Sms\SmsResult;

/** https://developers.termii.com/messaging-api */
class TermiiProvider extends HttpProvider
{
    public function name(): string
    {
        return 'termii';
    }

    protected function base(): string
    {
        return rtrim($this->setting('base_url') ?: 'https://v3.api.termii.com', '/');
    }

    public function send(string $to, string $message): SmsResult
    {
        $res = $this->attempt(fn () => $this->http()->post($this->base().'/api/sms/send', [
            'api_key' => $this->setting('api_key'),
            'to' => $this->digits($to),
            'from' => $this->setting('sender_id'),
            'sms' => $message,
            'type' => 'plain',
            'channel' => $this->setting('channel') ?: 'generic',
        ]));
        if ($res instanceof SmsResult) {
            return $res;
        }

        $id = $res->json('message_id');
        if ($res->successful() && $id) {
            return SmsResult::accepted((string) $id, (string) ($res->json('message') ?: 'Accepted by Termii'));
        }

        return $this->httpError($res, $res->json('message'));
    }

    public function testConnection(): SmsResult
    {
        $res = $this->attempt(fn () => $this->http()->get($this->base().'/api/get-balance', ['api_key' => $this->setting('api_key')]));
        if ($res instanceof SmsResult) {
            return $res;
        }
        if ($res->successful() && $res->json('balance') !== null) {
            return SmsResult::accepted(null, 'Connected to Termii. Balance: '.$res->json('balance').' '.$res->json('currency'));
        }

        return $this->httpError($res, $res->json('message'));
    }
}
