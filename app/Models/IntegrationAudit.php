<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IntegrationAudit extends Model
{
    protected $fillable = ['user_id', 'section', 'action', 'changes', 'ip_address'];

    protected $casts = ['changes' => 'array'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Save settings for a section and record which fields changed (names only, never values).
     *
     * @param  array<string, mixed>  $values  plain settings
     * @param  array<string, ?string>  $secrets  credentials; null/'' means "keep current"
     */
    public static function saveSettings(string $section, array $values, array $secrets = []): void
    {
        $changed = [];
        foreach ($values as $key => $value) {
            $new = is_array($value) ? json_encode(array_values($value)) : (string) $value;
            if ((string) Setting::get($key) !== $new) {
                $changed[] = $key;
            }
        }
        Setting::set($values);

        foreach ($secrets as $key => $value) {
            if ($value !== null && $value !== '') {
                Setting::setSecret($key, $value);
                $changed[] = $key.' (replaced)';
            }
        }

        static::record($section, 'updated', $changed);
    }

    public static function record(string $section, string $action, array $changes = []): void
    {
        static::create([
            'user_id' => auth()->id(),
            'section' => $section,
            'action' => $action,
            'changes' => $changes ?: null,
            'ip_address' => request()?->ip(),
        ]);
    }
}
