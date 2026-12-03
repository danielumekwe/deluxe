<?php

namespace App\Http\Controllers\Admin\Communication;

use App\Http\Controllers\Controller;
use App\Models\ChatConversation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ChatInboxController extends Controller
{
    public function index(Request $request)
    {
        return view('admin.communication.chat.index', $this->listData($request) + ['conversation' => null]);
    }

    public function show(Request $request, ChatConversation $conversation)
    {
        $this->markRead($conversation);

        return view('admin.communication.chat.index', $this->listData($request) + [
            'conversation' => $conversation->load('messages.user'),
        ]);
    }

    /** New messages for an open conversation (AJAX polling). */
    public function poll(Request $request, ChatConversation $conversation): JsonResponse
    {
        $this->markRead($conversation);
        $messages = $conversation->messages()->with('user:id,name')->where('id', '>', (int) $request->query('after', 0))->get();

        return response()->json([
            'status' => $conversation->status,
            'status_label' => $conversation->statusLabel(),
            'html' => $messages->map(fn ($m) => view('admin.communication.chat._message', ['m' => $m])->render())->implode(''),
            'last_id' => $messages->last()?->id,
        ]);
    }

    public function reply(Request $request, ChatConversation $conversation)
    {
        $data = $request->validate(['body' => ['required', 'string', 'max:2000']]);
        $message = $conversation->addMessage('agent', trim($data['body']), $request->user());

        if ($request->expectsJson()) {
            return response()->json(['html' => view('admin.communication.chat._message', ['m' => $message->load('user')])->render(), 'last_id' => $message->id, 'status_label' => $conversation->statusLabel()]);
        }

        return redirect()->route('admin.comm.chat.show', $conversation);
    }

    public function status(Request $request, ChatConversation $conversation)
    {
        $data = $request->validate(['status' => ['required', Rule::in(array_keys(ChatConversation::STATUSES))]]);
        $conversation->update(['status' => $data['status'], 'resolved_at' => $data['status'] === 'resolved' ? now() : null]);

        return back()->with('success', 'Conversation marked '.strtolower($conversation->statusLabel()).'.');
    }

    public function destroy(ChatConversation $conversation)
    {
        if ($conversation->status !== 'resolved') {
            return back()->with('error', 'Resolve the conversation before deleting it.');
        }
        $conversation->delete();

        return redirect()->route('admin.comm.chat.index')->with('success', 'Conversation deleted.');
    }

    /** Count of conversations with unread customer messages (sidebar badge). */
    public function unread(): JsonResponse
    {
        return response()->json(['count' => ChatConversation::where('admin_unread', '>', 0)->count()]);
    }

    private function markRead(ChatConversation $conversation): void
    {
        if ($conversation->admin_unread > 0) {
            $conversation->messages()->where('sender', 'customer')->whereNull('read_at')->update(['read_at' => now()]);
            $conversation->update(['admin_unread' => 0, 'status' => $conversation->status === 'new' ? 'open' : $conversation->status]);
        }
    }

    private function listData(Request $request): array
    {
        $status = $request->query('status');

        return [
            'conversations' => ChatConversation::with('latestMessage')
                ->search($request->query('q'))
                ->when(array_key_exists((string) $status, ChatConversation::STATUSES), fn ($q) => $q->where('status', $status))
                ->when($request->boolean('unread'), fn ($q) => $q->where('admin_unread', '>', 0))
                ->orderByDesc('last_message_at')->paginate(25)->withQueryString(),
            'counts' => ChatConversation::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
        ];
    }
}
