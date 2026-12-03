<?php

namespace App\Support;

use App\Models\Setting;

/** Click-to-chat link only (wa.me). No WhatsApp API, webhooks or automated messages. */
class WhatsApp
{
    public const POSITIONS = ['bottom-right' => 'Bottom right', 'bottom-left' => 'Bottom left'];

    /** E.164 number from settings, or null when missing/invalid. */
    public static function number(): ?string
    {
        return PhoneNumber::normalize(Setting::get('whatsapp_number'), (string) Setting::get('whatsapp_country_code', '234'));
    }

    public static function visible(): bool
    {
        return Setting::bool('whatsapp_enabled') && static::number() !== null;
    }

    public static function url(?string $message = null): ?string
    {
        $number = static::number();
        if (! $number) {
            return null;
        }
        $message ??= (string) Setting::get('whatsapp_message');

        return 'https://wa.me/'.PhoneNumber::digits($number).($message !== '' ? '?text='.rawurlencode($message) : '');
    }
}
