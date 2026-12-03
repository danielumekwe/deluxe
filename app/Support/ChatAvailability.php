<?php

namespace App\Support;

use App\Licensing\Licensing;
use App\Models\Setting;
use Illuminate\Support\Carbon;

class ChatAvailability
{
    public const MODES = ['hours' => 'Follow working hours', 'online' => 'Always online', 'offline' => 'Always offline (messages only)'];

    public const DAYS = [1 => 'Mon', 2 => 'Tue', 3 => 'Wed', 4 => 'Thu', 5 => 'Fri', 6 => 'Sat', 7 => 'Sun'];

    public static function enabled(): bool
    {
        return Setting::bool('chat_enabled') && Licensing::current()->allows('live_chat');
    }

    public static function online(?Carbon $at = null): bool
    {
        return match (Setting::get('chat_availability')) {
            'online' => true,
            'offline' => false,
            default => static::withinHours($at),
        };
    }

    public static function days(): array
    {
        return array_map('intval', json_decode((string) Setting::get('chat_days'), true) ?: []);
    }

    public static function withinHours(?Carbon $at = null): bool
    {
        $tz = Setting::get('chat_timezone') ?: config('app.timezone');
        $now = ($at ?? now())->copy()->setTimezone(in_array($tz, timezone_identifiers_list(), true) ? $tz : 'UTC');
        if (! in_array($now->dayOfWeekIso, static::days(), true)) {
            return false;
        }
        $time = $now->format('H:i');
        $open = (string) Setting::get('chat_open_time');
        $close = (string) Setting::get('chat_close_time');

        return $open <= $close ? ($time >= $open && $time < $close) : ($time >= $open || $time < $close); // overnight
    }

    public static function hoursLabel(): string
    {
        if (Setting::get('chat_availability') !== 'hours') {
            return '';
        }
        $days = static::days();
        $label = count($days) === 7 ? 'Every day' : implode(', ', array_map(fn ($d) => self::DAYS[$d], $days));

        return $label.', '.Setting::get('chat_open_time').'–'.Setting::get('chat_close_time').' ('.Setting::get('chat_timezone').')';
    }

    /** Settings the widget needs. No secrets. */
    public static function widgetConfig(): array
    {
        return [
            'online' => static::online(),
            'welcome' => Setting::get('chat_welcome'),
            'offline' => Setting::get('chat_offline_message'),
            'hours' => static::hoursLabel(),
            'require' => ['name' => Setting::bool('chat_require_name'), 'email' => Setting::bool('chat_require_email'), 'phone' => Setting::bool('chat_require_phone')],
            'poll' => max(3, min(60, (int) Setting::get('chat_poll_seconds', 5))) * 1000,
            'company' => Setting::get('company_name'),
        ];
    }
}
