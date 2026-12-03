<?php

namespace App\Services\Communication\Notifications;

use App\Models\Parcel;
use App\Models\ParcelEvent;
use App\Models\Setting;

class TemplateRenderer
{
    private const PATTERN = '/\{\{\s*([a-zA-Z0-9_\.]+)\s*\}\}/';

    /** Replace {{variables}}. In HTML mode values are escaped, so parcel data cannot inject markup. */
    public static function render(string $template, array $vars, bool $html = false): string
    {
        return preg_replace_callback(self::PATTERN, function ($m) use ($vars, $html) {
            if (! array_key_exists($m[1], $vars)) {
                return $m[0];
            }
            $value = (string) $vars[$m[1]];

            return $html ? e($value) : $value;
        }, $template);
    }

    /** @return list<string> placeholders that are not supported variables */
    public static function unknownVariables(string $template): array
    {
        preg_match_all(self::PATTERN, $template, $m);

        return array_values(array_unique(array_diff($m[1], array_keys(NotificationEvents::VARIABLES))));
    }

    public static function sampleVariables(): array
    {
        return array_map(fn ($v) => $v[1], NotificationEvents::VARIABLES) + [
            'company_name' => Setting::get('company_name'),
        ];
    }

    public static function variablesFor(Parcel $parcel, ?ParcelEvent $event = null): array
    {
        $parcel->loadMissing('merchant', 'branch');
        $days = (int) Setting::get('estimated_delivery_days', 2);
        $categories = Parcel::CATEGORIES;

        return [
            'company_name' => Setting::get('company_name'),
            'tracking_number' => $parcel->tracking_code,
            'sender_name' => $parcel->merchant?->business_name ?? '',
            'recipient_name' => $parcel->recipient_name,
            'parcel_description' => $parcel->description ?: ($categories[$parcel->category] ?? ucfirst((string) $parcel->category)),
            'origin' => $parcel->branch?->name ?: (string) $parcel->pickup_address,
            'destination' => $parcel->recipient_city ?: $parcel->recipient_address,
            'current_status' => $event?->title ?? $parcel->status->label(),
            'tracking_url' => route('track.show', $parcel->tracking_code),
            'estimated_delivery' => $parcel->delivered_at
                ? $parcel->delivered_at->format('D, M j, Y')
                : $parcel->created_at->copy()->addWeekdays(max(0, $days))->format('D, M j, Y'),
            'support_phone' => Setting::get('company_phone'),
        ];
    }
}
