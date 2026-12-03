<?php

namespace App\Services\Communication\Sms;

use App\Contracts\SmsProvider;
use App\Licensing\Licensing;
use App\Models\Setting;
use App\Services\Communication\Sms\Providers\AfricasTalkingProvider;
use App\Services\Communication\Sms\Providers\CustomHttpProvider;
use App\Services\Communication\Sms\Providers\TermiiProvider;
use App\Services\Communication\Sms\Providers\TwilioProvider;
use App\Services\Communication\Sms\Providers\VonageProvider;
use App\Support\PhoneNumber;
use InvalidArgumentException;

/**
 * Provider registry. To add a provider: implement App\Contracts\SmsProvider,
 * add it to PROVIDERS with its fields, and add any secret field to Setting::SECRET_KEYS.
 */
class SmsManager
{
    public const PROVIDERS = [
        'termii' => [
            'label' => 'Termii',
            'class' => TermiiProvider::class,
            'help' => 'Find your API key and base URL under Termii dashboard → API Settings. Sender IDs must be registered and approved by Termii before use; until then messages may be rejected.',
            'fields' => [
                ['api_key', 'API key', 'secret', true, null],
                ['sender_id', 'Sender ID', 'text', true, 'Up to 11 characters, approved by Termii.'],
                ['base_url', 'API base URL', 'url', false, 'Leave blank for https://v3.api.termii.com, or use the base URL shown in your dashboard.'],
                ['channel', 'Route', 'select:generic=Generic|dnd=DND (transactional; reaches DND numbers)', false, 'DND requires activation on your Termii account.'],
            ],
        ],
        'africastalking' => [
            'label' => "Africa's Talking",
            'class' => AfricasTalkingProvider::class,
            'help' => 'Use your app username (or "sandbox" for testing) and the API key generated in the AT dashboard. Leave Sender ID blank unless Africa\'s Talking has approved a shortcode or alphanumeric sender for you.',
            'fields' => [
                ['username', 'Username', 'text', true, null],
                ['api_key', 'API key', 'secret', true, null],
                ['sender_id', 'Sender ID (if approved)', 'text', false, null],
            ],
        ],
        'twilio' => [
            'label' => 'Twilio',
            'class' => TwilioProvider::class,
            'help' => 'Account SID and Auth Token are on the Twilio Console home page. The sender must be a Twilio number (or approved alphanumeric sender) that can send SMS to your customers\' country.',
            'fields' => [
                ['account_sid', 'Account SID', 'text', true, 'Starts with AC.'],
                ['auth_token', 'Auth Token', 'secret', true, null],
                ['from', 'Sender phone number', 'text', true, 'E.164 format, e.g. +15005550006, or an approved sender ID.'],
            ],
        ],
        'vonage' => [
            'label' => 'Vonage (Nexmo)',
            'class' => VonageProvider::class,
            'help' => 'API key and secret are in the Vonage API Dashboard. Many countries require a registered sender ID; check Vonage\'s country-specific rules.',
            'fields' => [
                ['api_key', 'API key', 'text', true, null],
                ['api_secret', 'API secret', 'secret', true, null],
                ['sender_id', 'Sender ID', 'text', true, 'Alphanumeric (approved) or a Vonage virtual number.'],
            ],
        ],
        'custom' => [
            'label' => 'Custom HTTP API',
            'class' => CustomHttpProvider::class,
            'help' => 'Connect any SMS gateway with an HTTP API. The body template is JSON with placeholders {to}, {to_digits}, {message} and {sender}. Private and internal network addresses are blocked.',
            'fields' => [
                ['endpoint', 'API endpoint', 'url', true, 'Full https:// URL of the send endpoint.'],
                ['method', 'HTTP method', 'select:POST=POST|GET=GET', true, null],
                ['body_format', 'Send parameters as', 'select:json=JSON body|form=Form fields|query=URL query string', true, null],
                ['auth_type', 'Authentication', 'select:none=None|bearer=Bearer token|header=API key header|query=API key in query string|basic=Basic auth', true, null],
                ['auth_header', 'Header / parameter name (or basic-auth username)', 'text', false, 'e.g. X-API-Key or api_key.'],
                ['api_key', 'API key / token / password', 'secret', false, null],
                ['sender_id', 'Sender ID', 'text', false, null],
                ['headers', 'Extra headers', 'textarea', false, 'One per line, e.g. X-Account: 123'],
                ['body', 'Request body template (JSON)', 'textarea', true, 'Example: '.CustomHttpProvider::DEFAULT_BODY],
                ['success_path', 'Success field (response mapping)', 'text', false, 'Dot path in the JSON response, e.g. status or data.code. Blank: any 2xx counts.'],
                ['success_value', 'Success value(s)', 'text', false, 'Comma-separated, e.g. success,0'],
                ['message_id_path', 'Message ID field', 'text', false, 'e.g. data.message_id'],
            ],
        ],
    ];

    public function provider(?string $name = null): SmsProvider
    {
        $name ??= Setting::get('sms_provider', 'termii');
        $class = self::PROVIDERS[$name]['class'] ?? throw new InvalidArgumentException("Unknown SMS provider [{$name}].");

        return app($class);
    }

    public static function enabled(): bool
    {
        return Setting::bool('sms_enabled') && static::isConfigured() && Licensing::current()->allows('sms');
    }

    public static function isConfigured(?string $name = null): bool
    {
        $name ??= Setting::get('sms_provider');
        foreach (self::PROVIDERS[$name]['fields'] ?? [] as [$field, , $type, $required]) {
            if (! $required) {
                continue;
            }
            $key = "sms_{$name}_{$field}";
            $value = $type === 'secret' ? Setting::secret($key) : Setting::get($key);
            if ($value === null || $value === '') {
                return false;
            }
        }

        return isset(self::PROVIDERS[$name]);
    }

    public static function normalize(?string $phone): ?string
    {
        return PhoneNumber::normalize($phone, (string) Setting::get('sms_default_country_code', '234'));
    }

    /** Validate the number, then send through the selected provider. */
    public function send(string $phone, string $message): SmsResult
    {
        $to = static::normalize($phone);
        if (! $to) {
            return SmsResult::rejected("Invalid phone number \"{$phone}\".");
        }
        if (! static::isConfigured()) {
            return SmsResult::rejected('SMS provider is not fully configured.');
        }

        return $this->provider()->send($to, $message);
    }

    public function testConnection(): SmsResult
    {
        return static::isConfigured()
            ? $this->provider()->testConnection()
            : SmsResult::rejected('Fill in all required fields for '.self::PROVIDERS[Setting::get('sms_provider')]['label'].' and save first.');
    }

    /** @return array{chars:int, segments:int, unicode:bool} */
    public static function segments(string $text): array
    {
        $unicode = (bool) preg_match('/[^\x0A\x0D\x20-\x7E£¥èéùìòÇØøÅåΔ_ΦΓΛΩΠΨΣΘΞÆæßÉÄÖÑÜ§¿äöñüà€\[\]{}\\\\^~|]/u', $text);
        $len = mb_strlen($text);
        [$single, $multi] = $unicode ? [70, 67] : [160, 153];

        return ['chars' => $len, 'segments' => $len <= $single ? 1 : (int) ceil($len / $multi), 'unicode' => $unicode];
    }
}
