<?php

namespace App\Services\Communication\Sms\Providers;

use App\Services\Communication\Sms\SmsResult;

/** https://developers.africastalking.com/docs/sms/sending */
class AfricasTalkingProvider extends HttpProvider
{
    public function name(): string
    {
        return 'africastalking';
    }

    protected function base(): string
    {
        return $this->setting('username') === 'sandbox' ? 'https://api.sandbox.africastalking.com' : 'https://api.africastalking.com';
    }

    public function send(string $to, string $message): SmsResult
    {
        $payload = array_filter([
            'username' => $this->setting('username'),
            'to' => $to,
            'message' => $message,
            'from' => $this->setting('sender_id'),
        ]);

        $res = $this->attempt(fn () => $this->http()->withHeaders(['apiKey' => (string) $this->setting('api_key')])
            ->asForm()->post($this->base().'/version1/messaging', $payload));
        if ($res instanceof SmsResult) {
            return $res;
        }
        if (! $res->successful()) {
            return $this->httpError($res);
        }

        $recipient = $res->json('SMSMessageData.Recipients.0');
        if (! $recipient) {
            return SmsResult::rejected('No recipient accepted: '.($res->json('SMSMessageData.Message') ?: $this->summary($res)));
        }
        // 100 Processed, 101 Sent, 102 Queued are accepted; anything else is a rejection.
        if (in_array((int) ($recipient['statusCode'] ?? 0), [100, 101, 102], true)) {
            return SmsResult::accepted($recipient['messageId'] ?? null, 'Accepted by Africa\'s Talking: '.($recipient['status'] ?? 'Sent'));
        }

        $retry = in_array((int) ($recipient['statusCode'] ?? 0), [500, 501, 502], true);

        return $retry
            ? SmsResult::failed('Africa\'s Talking error: '.($recipient['status'] ?? 'unknown'), true)
            : SmsResult::rejected('Rejected by Africa\'s Talking: '.($recipient['status'] ?? 'unknown'));
    }

    public function testConnection(): SmsResult
    {
        $res = $this->attempt(fn () => $this->http()->withHeaders(['apiKey' => (string) $this->setting('api_key')])
            ->get($this->base().'/version1/user', ['username' => $this->setting('username')]));
        if ($res instanceof SmsResult) {
            return $res;
        }
        if ($res->successful() && $res->json('UserData.balance') !== null) {
            return SmsResult::accepted(null, 'Connected to Africa\'s Talking. Balance: '.$res->json('UserData.balance'));
        }

        return $this->httpError($res);
    }
}
