<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class ChatConversation extends Model
{
    public const STATUSES = ['new' => 'New', 'open' => 'Open', 'waiting' => 'Waiting for customer', 'resolved' => 'Resolved'];

    protected $fillable = ['token_hash', 'status', 'name', 'email', 'phone', 'admin_unread', 'customer_unread', 'last_message_at', 'resolved_at', 'ip_address', 'user_agent', 'page_url'];

    protected $hidden = ['token_hash', 'ip_address', 'user_agent'];

    protected $casts = ['last_message_at' => 'datetime', 'resolved_at' => 'datetime'];

    protected $attributes = ['status' => 'new', 'admin_unread' => 0, 'customer_unread' => 0];

    public function messages(): HasMany
    {
        return $this->hasMany(ChatMessage::class)->orderBy('id');
    }

    public function latestMessage(): HasOne
    {
        return $this->hasOne(ChatMessage::class)->latestOfMany();
    }

    /** Create a conversation and return [conversation, plain token]. Only the token's hash is stored. */
    public static function start(array $attributes): array
    {
        $token = Str::random(48);
        $conversation = static::create([...$attributes, 'token_hash' => hash('sha256', $token), 'last_message_at' => now()]);

        return [$conversation, $token];
    }

    public static function findByToken(?string $token): ?self
    {
        if (! is_string($token) || strlen($token) !== 48) {
            return null;
        }

        return static::where('token_hash', hash('sha256', $token))->first();
    }

    public function addMessage(string $sender, string $body, ?User $user = null): ChatMessage
    {
        $message = $this->messages()->create(['sender' => $sender, 'body' => $body, 'user_id' => $user?->id]);

        $this->last_message_at = now();
        if ($sender === 'customer') {
            $this->admin_unread++;
            if (in_array($this->status, ['waiting', 'resolved'], true)) {
                $this->status = 'open';
                $this->resolved_at = null;
            }
        } else {
            $this->customer_unread++;
            if ($sender === 'agent') {
                $this->status = 'waiting';
            }
        }
        $this->save();

        return $message;
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst($this->status);
    }

    public function displayName(): string
    {
        return $this->name ?: ($this->email ?: ($this->phone ?: 'Visitor #'.$this->id));
    }

    public function scopeSearch(Builder $q, ?string $term): Builder
    {
        $term = trim((string) $term);
        if ($term === '') {
            return $q;
        }

        return $q->where(fn ($w) => $w->where('name', 'like', "%{$term}%")->orWhere('email', 'like', "%{$term}%")
            ->orWhere('phone', 'like', "%{$term}%")
            ->orWhereHas('messages', fn ($m) => $m->where('body', 'like', "%{$term}%")));
    }
}
