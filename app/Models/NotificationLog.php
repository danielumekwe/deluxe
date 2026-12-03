<?php

namespace App\Models;

use App\Services\Communication\Notifications\NotificationEvents;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Communication log: one row per email/SMS. "accepted" = provider took it; "delivered" only on confirmation. */
class NotificationLog extends Model
{
    public const STATUSES = ['queued' => 'Queued', 'sending' => 'Sending', 'accepted' => 'Accepted', 'delivered' => 'Delivered', 'failed' => 'Failed', 'rejected' => 'Rejected'];

    protected $fillable = ['parcel_id', 'channel', 'event', 'provider', 'provider_message_id', 'recipient', 'subject', 'message', 'status', 'attempts', 'error', 'response', 'dedupe_key', 'sent_at', 'delivered_at'];

    protected $casts = ['sent_at' => 'datetime', 'delivered_at' => 'datetime', 'attempts' => 'integer'];

    protected $hidden = ['dedupe_key'];

    public function parcel(): BelongsTo
    {
        return $this->belongsTo(Parcel::class);
    }

    /** Readable message text (WhatsApp rows store the template parameters as JSON). */
    public function displayMessage(): ?string
    {
        if ($this->channel === 'whatsapp' && $this->message) {
            return json_decode($this->message, true)['text'] ?? null;
        }

        return $this->message;
    }

    public function canRetry(): bool
    {
        return in_array($this->status, ['failed', 'rejected'], true) && $this->message !== null && $this->event !== null && $this->event !== 'test';
    }

    public function eventLabel(): string
    {
        return $this->event === 'test' ? 'Test message' : (NotificationEvents::definitions()[$this->event]['label'] ?? ($this->event ?: 'Legacy'));
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst((string) $this->status);
    }
}
