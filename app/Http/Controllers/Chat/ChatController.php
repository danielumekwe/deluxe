<?php

namespace App\Http\Controllers\Chat;

use App\Http\Controllers\Controller;
use App\Models\ChatConversation;
use App\Models\Setting;
use App\Support\ChatAvailability;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Public live-chat endpoints for guests. A conversation is reachable only with its
 * secret token (sent in the X-Chat-Token header; only its SHA-256 hash is stored).
 */
class ChatController extends Controller
{
    public function start(Request $request): JsonResponse
    {
        abort_unless(ChatAvailability::enabled(), 404);
        $this->rejectBots($request);

        $data = $request->validate([
            'name' => [Setting::bool('chat_require_name') ? 'required' : 'nullable', 'string', 'max:100', 'not_regex:/[\r\n<>]/'],
            'email' => [Setting::bool('chat_require_email') ? 'required' : 'nullable', 'email', 'max:150'],
            'phone' => [Setting::bool('chat_require_phone') ? 'required' : 'nullable', 'string', 'max:30', 'regex:/^[0-9+\s().\-]{7,30}$/'],
            'message' => ['required', 'string', 'max:2000'],
            'page' => ['nullable', 'string', 'max:255'],
        ]);
        $this->rejectSpam($data['message']);

        [$conversation, $token] = ChatConversation::start([
            'name' => $data['name'] ?? null,
            'email' => $data['email'] ?? null,
            'phone' => $data['phone'] ?? null,
            'ip_address' => $request->ip(),
            'user_agent' => mb_substr((string) $request->userAgent(), 0, 255),
            'page_url' => filter_var($data['page'] ?? null, FILTER_VALIDATE_URL) ? mb_substr($data['page'], 0, 255) : null,
        ]);
        $conversation->addMessage('customer', trim($data['message']));

        $auto = ChatAvailability::online() ? Setting::get('chat_greeting') : Setting::get('chat_offline_message');
        if (filled($auto)) {
            $conversation->addMessage('system', $auto);
        }
        $conversation->update(['customer_unread' => 0]); // the visitor sees these in this response

        return response()->json(['token' => $token] + $this->state($conversation, 0), 201);
    }

    public function poll(Request $request): JsonResponse
    {
        $conversation = $this->conversation($request);
        if ($request->boolean('open')) {
            $this->markRead($conversation);
        }

        return response()->json($this->state($conversation, (int) $request->query('after', 0)));
    }

    public function send(Request $request): JsonResponse
    {
        $conversation = $this->conversation($request);
        $this->rejectBots($request);
        $data = $request->validate(['message' => ['required', 'string', 'max:2000']]);
        $this->rejectSpam($data['message']);

        $last = $conversation->messages()->reorder('id', 'desc')->where('sender', 'customer')->first();
        if ($last && $last->body === trim($data['message']) && $last->created_at->gt(now()->subMinute())) {
            throw ValidationException::withMessages(['message' => 'You just sent that message.']);
        }

        $conversation->addMessage('customer', trim($data['message']));
        $this->markRead($conversation);

        return response()->json($this->state($conversation, (int) $request->input('after', 0)));
    }

    private function conversation(Request $request): ChatConversation
    {
        abort_unless(ChatAvailability::enabled(), 404);

        return ChatConversation::findByToken($request->header('X-Chat-Token')) ?? abort(404);
    }

    private function markRead(ChatConversation $conversation): void
    {
        if ($conversation->customer_unread > 0) {
            $conversation->messages()->where('sender', '!=', 'customer')->whereNull('read_at')->update(['read_at' => now()]);
            $conversation->update(['customer_unread' => 0]);
        }
    }

    private function state(ChatConversation $conversation, int $after): array
    {
        return [
            'status' => $conversation->status,
            'online' => ChatAvailability::online(),
            'unread' => $conversation->customer_unread,
            'messages' => $conversation->messages()->with('user:id,name')->where('id', '>', $after)->limit(200)->get()
                ->map->toWidget()->values(),
        ];
    }

    /** Honeypot field: real visitors never fill it. */
    private function rejectBots(Request $request): void
    {
        if (filled($request->input('website'))) {
            throw ValidationException::withMessages(['message' => 'Message could not be sent.']);
        }
    }

    private function rejectSpam(string $message): void
    {
        if (preg_match_all('~https?://|www\.~i', $message) > 3) {
            throw ValidationException::withMessages(['message' => 'Please include no more than 3 links.']);
        }
    }
}
