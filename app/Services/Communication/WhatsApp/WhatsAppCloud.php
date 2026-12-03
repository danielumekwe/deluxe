<?php

namespace App\Services\Communication\WhatsApp;

use App\Licensing\Licensing;
use App\Models\Setting;
use App\Models\WhatsAppTemplate;
use App\Services\Communication\Sms\SmsResult;
use App\Support\PhoneNumber;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Official WhatsApp Business Platform (Cloud API) client.
 * Sends approved template messages only (business-initiated), so it works outside the
 * 24-hour customer service window. No WhatsApp Web automation.
 */
class WhatsAppCloud
{
    public const GRAPH = 'https://graph.facebook.com';

    /** Graph API error codes that are temporary (throttling, service errors). */
    private const RETRYABLE_CODES = [1, 2, 4, 17, 341, 80007, 130429, 131000, 131016, 131048, 131056];

    public static function enabled(): bool
    {
        return Setting::bool('whatsapp_api_enabled') && static::isConfigured() && Licensing::current()->allows('whatsapp');
    }

    public static function isConfigured(): bool
    {
        return filled(Setting::get('whatsapp_api_phone_number_id')) && Setting::hasSecret('whatsapp_api_access_token');
    }

    public static function normalize(?string $phone): ?string
    {
        return PhoneNumber::normalize($phone, (string) Setting::get('whatsapp_country_code', '234'));
    }

    private function version(): string
    {
        $v = (string) Setting::get('whatsapp_api_version', 'v21.0');

        return preg_match('/^v\d{1,2}\.\d$/', $v) ? $v : 'v21.0';
    }

    private function http(): PendingRequest
    {
        return Http::baseUrl(self::GRAPH.'/'.$this->version())
            ->withToken((string) Setting::secret('whatsapp_api_access_token'))
            ->timeout(20)->connectTimeout(10)->withoutRedirecting()->acceptJson();
    }

    /** Send an approved template. $values are the body parameters in order. */
    public function sendTemplate(string $phone, WhatsAppTemplate $template, array $values): SmsResult
    {
        if (! static::isConfigured()) {
            return SmsResult::rejected('WhatsApp Cloud API is not configured.');
        }
        $to = static::normalize($phone);
        if (! $to) {
            return SmsResult::rejected("Invalid phone number \"{$phone}\".");
        }
        if (! $template->usable()) {
            return SmsResult::rejected("Template {$template->label()} is not usable (status {$template->status}".($template->unsupported_reason ? ", {$template->unsupported_reason}" : '').').');
        }
        $names = $template->placeholders();
        if (count($values) !== count($names)) {
            return SmsResult::rejected('Parameter count does not match template '.$template->label().'.');
        }

        $parameters = [];
        foreach ($names as $i => $name) {
            // WhatsApp rejects parameters with new lines, tabs or more than 4 consecutive spaces.
            $text = mb_substr(trim(preg_replace('/\s{2,}|[\r\n\t]/', ' ', (string) $values[$i])), 0, 1000);
            $parameters[] = ['type' => 'text', 'text' => $text !== '' ? $text : '-'] + (ctype_digit($name) ? [] : ['parameter_name' => $name]);
        }

        $payload = [
            'messaging_product' => 'whatsapp',
            'recipient_type' => 'individual',
            'to' => PhoneNumber::digits($to),
            'type' => 'template',
            'template' => array_filter([
                'name' => $template->name,
                'language' => ['code' => $template->language],
                'components' => $parameters ? [['type' => 'body', 'parameters' => $parameters]] : null,
            ]),
        ];

        $res = $this->attempt(fn () => $this->http()->post(rawurlencode((string) Setting::get('whatsapp_api_phone_number_id')).'/messages', $payload));
        if ($res instanceof SmsResult) {
            return $res;
        }
        $id = $res->json('messages.0.id');
        if ($res->successful() && $id) {
            return SmsResult::accepted((string) $id, 'Accepted by WhatsApp Cloud API'.($res->json('messages.0.message_status') ? ' ('.$res->json('messages.0.message_status').')' : ''));
        }

        return $this->error($res);
    }

    public function testConnection(): SmsResult
    {
        if (! static::isConfigured()) {
            return SmsResult::rejected('Enter the Phone Number ID and access token, then save.');
        }
        $res = $this->attempt(fn () => $this->http()->get(rawurlencode((string) Setting::get('whatsapp_api_phone_number_id')), ['fields' => 'display_phone_number,verified_name,quality_rating']));
        if ($res instanceof SmsResult) {
            return $res;
        }
        if ($res->successful() && $res->json('display_phone_number')) {
            return SmsResult::accepted(null, 'Connected to WhatsApp number '.$res->json('display_phone_number').' ("'.$res->json('verified_name').'"), quality rating '.($res->json('quality_rating') ?: 'unknown').'.');
        }

        return $this->error($res);
    }

    /**
     * Fetch templates from WhatsApp Manager and store them locally.
     *
     * @return array{ok: bool, message: string}
     */
    public function syncTemplates(): array
    {
        $waba = (string) Setting::get('whatsapp_api_business_account_id');
        if (! static::isConfigured() || $waba === '') {
            return ['ok' => false, 'message' => 'Save the WhatsApp Business Account ID and access token first.'];
        }

        $url = rawurlencode($waba).'/message_templates';
        $query = ['fields' => 'name,language,status,category,components', 'limit' => 100];
        $count = 0;
        for ($page = 0; $page < 10 && $url; $page++) {
            $res = $this->attempt(fn () => $this->http()->get($url, $query));
            if ($res instanceof SmsResult) {
                return ['ok' => false, 'message' => $res->summary];
            }
            if (! $res->successful()) {
                return ['ok' => false, 'message' => $this->error($res)->summary];
            }
            foreach ($res->json('data') ?? [] as $t) {
                $this->storeTemplate($t);
                $count++;
            }
            $after = $res->json('paging.cursors.after');
            $url = $res->json('paging.next') && $after ? $url : null;
            $query['after'] = $after;
        }

        return ['ok' => true, 'message' => "Synced {$count} template(s) from WhatsApp Manager."];
    }

    private function storeTemplate(array $t): void
    {
        $body = null;
        $unsupported = [];
        foreach ($t['components'] ?? [] as $c) {
            $type = strtoupper($c['type'] ?? '');
            if ($type === 'BODY') {
                $body = (string) ($c['text'] ?? '');
            } elseif ($type === 'HEADER' && (($c['format'] ?? 'TEXT') !== 'TEXT' || str_contains((string) ($c['text'] ?? ''), '{{'))) {
                $unsupported[] = 'header needs a parameter or media';
            } elseif ($type === 'BUTTONS') {
                foreach ($c['buttons'] ?? [] as $b) {
                    if (str_contains((string) ($b['url'] ?? ''), '{{') || in_array($b['type'] ?? '', ['COPY_CODE', 'OTP', 'FLOW', 'CATALOG', 'MPM'], true)) {
                        $unsupported[] = 'button needs a parameter';
                        break;
                    }
                }
            }
        }

        WhatsAppTemplate::updateOrCreate(
            ['name' => mb_substr((string) $t['name'], 0, 512), 'language' => mb_substr((string) $t['language'], 0, 15)],
            [
                'category' => $t['category'] ?? null,
                'status' => strtoupper((string) ($t['status'] ?? 'UNKNOWN')),
                'body' => $body,
                'parameter_count' => count(WhatsAppTemplate::placeholdersIn($body)),
                'unsupported_reason' => $unsupported ? implode('; ', array_unique($unsupported)) : null,
                'source' => 'synced',
                'synced_at' => now(),
            ],
        );
    }

    private function attempt(callable $request): Response|SmsResult
    {
        try {
            return $request();
        } catch (ConnectionException) {
            return SmsResult::failed('Could not reach WhatsApp (timeout or connection error). It will be retried.', true);
        } catch (Throwable $e) {
            return SmsResult::failed('Request error: '.$this->scrub($e->getMessage()), true);
        }
    }

    /** Classify a Graph API error without exposing the token. */
    private function error(Response $res): SmsResult
    {
        $code = (int) $res->json('error.code');
        $text = trim('(#'.($code ?: $res->status()).') '.($res->json('error.message') ?? 'HTTP '.$res->status()).' '.($res->json('error.error_data.details') ?? ''));
        $text = mb_strimwidth($this->scrub($text), 0, 400, '…');

        return match (true) {
            $res->status() === 429 || in_array($code, self::RETRYABLE_CODES, true) => SmsResult::failed("Rate limited or temporary WhatsApp error: {$text}", true),
            $res->serverError() => SmsResult::failed("WhatsApp server error: {$text}", true),
            $code === 190 || $res->status() === 401 => SmsResult::rejected("Access token invalid or expired: {$text}"),
            default => SmsResult::rejected($text),
        };
    }

    private function scrub(string $text): string
    {
        foreach (['whatsapp_api_access_token', 'whatsapp_api_app_secret'] as $key) {
            if ($secret = Setting::secret($key)) {
                $text = str_replace($secret, '[redacted]', $text);
            }
        }

        return preg_replace('/access_token=[^&\s]+/', 'access_token=[redacted]', $text);
    }
}
