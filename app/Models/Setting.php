<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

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
        'notify_sms' => '1',
        'notify_email' => '1',
        'notify_statuses' => '["pending","picked_up","out_for_delivery","delivered","failed_delivery","returned"]',
        'sms_template' => '{company}: Parcel {code} is now "{status}". Track: {url}',
    ];

    public $timestamps = false;

    public $incrementing = false;

    protected $primaryKey = 'key';

    protected $keyType = 'string';

    protected $fillable = ['key', 'value'];

    public static function get(string $key, mixed $default = null): mixed
    {
        $all = Cache::rememberForever('settings', fn () => static::pluck('value', 'key')->all());

        return $all[$key] ?? self::DEFAULTS[$key] ?? $default;
    }

    public static function set(array $values): void
    {
        foreach ($values as $key => $value) {
            static::updateOrCreate(['key' => $key], ['value' => is_array($value) ? json_encode(array_values($value)) : $value]);
        }
        Cache::forget('settings');
    }

    /** @return list<string> */
    public static function notifyStatuses(): array
    {
        return json_decode((string) static::get('notify_statuses', '[]'), true) ?: [];
    }
}
