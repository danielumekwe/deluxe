<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChatMessage extends Model
{
    protected $fillable = ['sender', 'body', 'user_id', 'read_at'];

    protected $casts = ['read_at' => 'datetime'];

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(ChatConversation::class, 'chat_conversation_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Shape sent to the public widget: no agent identity beyond a first name, no internal ids. */
    public function toWidget(): array
    {
        return [
            'id' => $this->id,
            'from' => $this->sender,
            'name' => $this->sender === 'agent' ? (strtok((string) $this->user?->name, ' ') ?: 'Support') : null,
            'body' => $this->body,
            'at' => $this->created_at->toIso8601String(),
        ];
    }
}
