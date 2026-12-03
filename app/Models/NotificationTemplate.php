<?php

namespace App\Models;

use App\Services\Communication\Notifications\NotificationEvents;
use Illuminate\Database\Eloquent\Model;

class NotificationTemplate extends Model
{
    protected $fillable = ['event', 'email_enabled', 'sms_enabled', 'recipients', 'email_subject', 'email_body', 'sms_body'];

    protected $casts = ['email_enabled' => 'boolean', 'sms_enabled' => 'boolean'];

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
            'email_enabled' => $d['email_enabled'], 'sms_enabled' => $d['sms_enabled'], 'recipients' => $d['recipients'],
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
