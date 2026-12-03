<?php

namespace App\Models;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;

class Setting extends Model
{
    public const DEFAULTS = [
        'company_name' => 'Delix Logistics',
        'company_email' => 'support@delix.test',
        'company_phone' => '+1 555 0100',
        'company_address' => '100 Dispatch Way, Metro City',
        'currency_symbol' => '$',
        'delivery_base_charge' => '5.00',
        'delivery_included_kg' => '1',
        'delivery_per_kg' => '1.00',
        'rider_commission_type' => 'flat',
        'rider_commission_value' => '2.00',
        'estimated_delivery_days' => '2',

        // Email / SMTP
        'mail_enabled' => '0',
        'mail_driver' => 'smtp',
        'mail_host' => '',
        'mail_port' => '587',
        'mail_encryption' => 'tls',
        'mail_username' => '',
        'mail_from_address' => '',
        'mail_from_name' => '',
        'mail_reply_to' => '',
        'mail_timeout' => '15',

        // SMS
        'sms_enabled' => '0',
        'sms_provider' => 'termii',
        'sms_default_country_code' => '234',
        'sms_timeout' => '15',

        // WhatsApp click-to-chat
        'whatsapp_enabled' => '0',
        'whatsapp_number' => '',
        'whatsapp_country_code' => '234',
        'whatsapp_message' => 'Hello, I would like to make an enquiry about your courier services.',
        'whatsapp_tooltip' => 'Chat with us on WhatsApp',
        'whatsapp_position' => 'bottom-right',
        'whatsapp_availability' => '',

        // WhatsApp Business Platform (Cloud API)
        'whatsapp_api_enabled' => '0',
        'whatsapp_api_phone_number_id' => '',
        'whatsapp_api_business_account_id' => '',
        'whatsapp_api_version' => 'v21.0',

        // Live chat
        'chat_enabled' => '0',
        'chat_welcome' => 'Hi there! How can we help you today?',
        'chat_greeting' => 'Thanks for reaching out. An agent will reply shortly.',
        'chat_offline_message' => 'We are offline right now. Leave a message and we will reply as soon as we are back.',
        'chat_availability' => 'hours',
        'chat_days' => '[1,2,3,4,5,6]',
        'chat_open_time' => '08:00',
        'chat_close_time' => '18:00',
        'chat_timezone' => 'Africa/Lagos',
        'chat_require_name' => '1',
        'chat_require_email' => '0',
        'chat_require_phone' => '0',
        'chat_color' => '#ea580c',
        'chat_position' => 'bottom-right',
        'chat_poll_seconds' => '5',
        'chat_retention_days' => '180',
    ];

    /** Settings stored encrypted (Laravel Crypt, APP_KEY). Never sent to the browser. */
    public const SECRET_KEYS = [
        'mail_password',
        'sms_termii_api_key', 'sms_africastalking_api_key', 'sms_twilio_auth_token',
        'sms_vonage_api_secret', 'sms_custom_api_key',
        'whatsapp_api_access_token', 'whatsapp_api_app_secret', 'whatsapp_api_verify_token',
        'license_key',
    ];

    public $timestamps = false;

    public $incrementing = false;

    protected $primaryKey = 'key';

    protected $keyType = 'string';

    protected $fillable = ['key', 'value'];

    public static function get(string $key, mixed $default = null): mixed
    {
        $all = Cache::rememberForever('settings', fn () => static::pluck('value', 'key')->all());

        if (in_array($key, self::SECRET_KEYS, true)) {
            return null; // use secret()
        }

        return $all[$key] ?? self::DEFAULTS[$key] ?? $default;
    }

    public static function set(array $values): void
    {
        foreach ($values as $key => $value) {
            if (in_array($key, self::SECRET_KEYS, true)) {
                static::setSecret($key, $value);

                continue;
            }
            static::updateOrCreate(['key' => $key], ['value' => is_array($value) ? json_encode(array_values($value)) : $value]);
        }
        Cache::forget('settings');
    }

    public static function bool(string $key): bool
    {
        return filter_var(static::get($key), FILTER_VALIDATE_BOOL);
    }

    /** Store a credential encrypted. Null/empty clears it. */
    public static function setSecret(string $key, ?string $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => ($value === null || $value === '') ? null : Crypt::encryptString($value)]);
        Cache::forget('settings');
    }

    /** Decrypted credential, for server-side use only. */
    public static function secret(string $key): ?string
    {
        $raw = Cache::rememberForever('settings', fn () => static::pluck('value', 'key')->all())[$key] ?? null;
        if (! $raw) {
            return null;
        }

        try {
            return Crypt::decryptString($raw);
        } catch (DecryptException) {
            return null; // APP_KEY changed: credential must be re-entered
        }
    }

    public static function hasSecret(string $key): bool
    {
        return static::secret($key) !== null;
    }

    /** Masked hint for a saved credential, e.g. "••••••••3f9a". */
    public static function mask(string $key): ?string
    {
        $value = static::secret($key);

        return $value === null ? null : str_repeat('•', 8).(strlen($value) > 8 ? substr($value, -4) : '');
    }
}
