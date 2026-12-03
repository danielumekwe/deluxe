<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A message template as approved (or not) in WhatsApp Manager. Editing this record never
 * changes or approves the template at WhatsApp; approval only happens in WhatsApp Manager.
 */
class WhatsAppTemplate extends Model
{
    protected $table = 'whatsapp_templates';

    protected $fillable = ['name', 'language', 'category', 'status', 'body', 'parameter_count', 'unsupported_reason', 'source', 'synced_at'];

    protected $casts = ['synced_at' => 'datetime', 'parameter_count' => 'integer'];

    public function usable(): bool
    {
        // Manually entered templates cannot be verified here; WhatsApp rejects the send if not approved.
        return ! $this->unsupported_reason && ($this->status === 'APPROVED' || ($this->source === 'manual' && $this->status === 'UNKNOWN'));
    }

    /** Placeholders in the body, in sending order: {{1}}, {{2}}… or named ones like {{order_id}}. */
    public static function placeholdersIn(?string $body): array
    {
        preg_match_all('/\{\{\s*([A-Za-z0-9_]+)\s*\}\}/', (string) $body, $m);
        $names = array_values(array_unique($m[1]));
        if ($names && collect($names)->every(fn ($n) => ctype_digit($n))) {
            sort($names, SORT_NUMERIC);
        }

        return $names;
    }

    public function placeholders(): array
    {
        $names = static::placeholdersIn($this->body);

        // Manually entered templates without a body: positional parameters 1..n.
        return $names ?: array_map('strval', range(1, $this->parameter_count ?: 0) ?: []);
    }

    /** Body with parameter values filled in, for previews and the log. */
    public function render(array $values): string
    {
        $map = [];
        foreach ($this->placeholders() as $i => $name) {
            $map[$name] = $values[$i] ?? '';
        }

        return preg_replace_callback('/\{\{\s*([A-Za-z0-9_]+)\s*\}\}/', fn ($m) => $map[$m[1]] ?? $m[0], (string) $this->body)
            ?: $this->name.'('.implode(', ', $values).')';
    }

    public function statusLabel(): string
    {
        return $this->source === 'manual' && $this->status === 'UNKNOWN' ? 'Not verified (entered manually)' : ucfirst(strtolower($this->status));
    }

    public function label(): string
    {
        return "{$this->name} ({$this->language})";
    }
}
