<?php

namespace App\Services\Communication\Sms\Providers;

use App\Services\Communication\Sms\SmsResult;

/** https://www.twilio.com/docs/messaging/api/message-resource#create-a-message-resource */
class TwilioProvider extends HttpProvider
{
    public function name(): string
    {
        return 'twilio';
    }

    protected function base(): string
    {
        return 'https://api.twilio.com/2010-04-01/Accounts/'.rawurlencode((string) $this->setting('account_sid'));
    }

    protected function auth()
    {
        return $this->http()->withBasicAuth((string) $this->setting('account_sid'), (string) $this->setting('auth_token'));
    }

    public function send(string $to, string $message): SmsResult
    {
        $res = $this->attempt(fn () => $this->auth()->asForm()->post($this->base().'/Messages.json', [
            'To' => $to,
            'From' => $this->setting('from'),
            'Body' => $message,
        ]));
        if ($res instanceof SmsResult) {
            return $res;
        }
        if ($res->successful() && $res->json('sid')) {
            return SmsResult::accepted($res->json('sid'), 'Accepted by Twilio (status: '.$res->json('status').')');
        }

        return $this->httpError($res, trim($res->json('message').' (code '.$res->json('code').')'));
    }

    public function testConnection(): SmsResult
    {
        $res = $this->attempt(fn () => $this->auth()->get($this->base().'.json'));
        if ($res instanceof SmsResult) {
            return $res;
        }
        if ($res->successful()) {
            return SmsResult::accepted(null, 'Connected to Twilio account "'.$res->json('friendly_name').'" (status: '.$res->json('status').').');
        }

        return $this->httpError($res, $res->json('message'));
    }
}
