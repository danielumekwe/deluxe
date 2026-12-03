<?php

namespace App\Models;

use App\Services\Communication\Notifications\NotificationEvents;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NotificationTemplate extends Model
{
    protected $fillable = ['event', 'email_enabled', 'sms_enabled', 'whatsapp_enabled', 'recipients', 'email_subject', 'email_body', 'sms_body', 'whatsapp_template_id', 'whatsapp_parameters'];

    protected $casts = ['email_enabled' => 'boolean', 'sms_enabled' => 'boolean', 'whatsapp_enabled' => 'boolean', 'whatsapp_parameters' => 'array'];

    public function whatsappTemplate(): BelongsTo
    {
        return $this->belongsTo(WhatsAppTemplate::class);
    }

    /** Why WhatsApp cannot be sent for this event, or null when the mapping is complete. */
    public function whatsappProblem(): ?string
    {
        $wa = $this->whatsappTemplate;
        if (! $wa) {
            return 'No WhatsApp template selected.';
        }
        if (! $wa->usable()) {
            return "Template {$wa->label()} is not usable ({$wa->statusLabel()}".($wa->unsupported_reason ? ", {$wa->unsupported_reason}" : '').').';
        }
        $params = $this->whatsapp_parameters ?? [];
        if (count($params) !== count($wa->placeholders())) {
            return 'Map every template parameter to a variable.';
        }
        foreach ($params as $p) {
            if (! array_key_exists((string) $p, NotificationEvents::VARIABLES)) {
                return 'Unknown variable in the parameter mapping.';
            }
        }

        return null;
    }

    public function getRouteKeyName(): string
    {
        return 'event';
    }

    /** The template for an event, created from the defaults the first time it is needed. */
    public static function forEvent(string $event): self
    {
        return static::firstOrCreate(['event' => $event], static::defaults($event));
    }

    /** Make sure every event has a row (template list page, seeding). */
    public static function ensureAll(): void
    {
        foreach (array_keys(NotificationEvents::definitions()) as $event) {
            static::forEvent($event);
        }
    }

    public static function defaults(string $event): array
    {
        $d = NotificationEvents::definitions()[$event];

        return [
            'email_enabled' => $d['email_enabled'], 'sms_enabled' => $d['sms_enabled'], 'whatsapp_enabled' => false, 'recipients' => $d['recipients'],
            'email_subject' => $d['email_subject'], 'email_body' => $d['email_body'], 'sms_body' => $d['sms_body'],
        ];
    }

    public function restoreDefault(): void
    {
        $this->update(collect(static::defaults($this->event))->only(['email_subject', 'email_body', 'sms_body', 'recipients'])->all());
    }

    public function label(): string
    {
        return NotificationEvents::definitions()[$this->event]['label'] ?? $this->event;
    }

    public function when(): string
    {
        return NotificationEvents::definitions()[$this->event]['when'] ?? '';
    }
}
