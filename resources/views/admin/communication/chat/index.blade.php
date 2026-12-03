@php($statusColors = ['new' => 'bg-sky-100 text-sky-800', 'open' => 'bg-amber-100 text-amber-800', 'waiting' => 'bg-violet-100 text-violet-800', 'resolved' => 'bg-emerald-100 text-emerald-800'])
<x-layouts.app title="Live Chat">
    <x-page-header title="Live chat" subtitle="Conversations from the website chat widget.">
        <x-slot:actions><a href="{{ route('admin.comm.chat.settings') }}" class="btn-secondary">Chat settings</a></x-slot:actions>
    </x-page-header>

    @unless (\App\Support\ChatAvailability::enabled())
        <p class="mb-4 rounded-xl bg-amber-50 p-4 text-sm text-amber-900 ring-1 ring-amber-200">The chat widget is turned off, so visitors cannot start new conversations. <a href="{{ route('admin.comm.chat.settings') }}" class="font-semibold underline">Turn it on</a>.</p>
    @endunless

    <div class="grid gap-6 lg:grid-cols-[22rem_1fr]">
        <section class="card flex flex-col overflow-hidden {{ $conversation ? 'hidden lg:flex' : '' }}">
            <form method="GET" action="{{ route('admin.comm.chat.index') }}" class="space-y-2 border-b border-slate-100 p-3">
                <input type="search" name="q" value="{{ request('q') }}" placeholder="Search name, email, phone, message" class="input py-1.5 text-sm">
                <div class="flex flex-wrap gap-1.5 text-xs">
                    <a href="{{ route('admin.comm.chat.index', request()->only('q')) }}" class="rounded-full px-2.5 py-1 {{ ! request('status') && ! request('unread') ? 'bg-ink-900 text-white' : 'bg-slate-100 text-slate-600' }}">All</a>
                    <a href="{{ route('admin.comm.chat.index', request()->only('q') + ['unread' => 1]) }}" class="rounded-full px-2.5 py-1 {{ request('unread') ? 'bg-ink-900 text-white' : 'bg-slate-100 text-slate-600' }}">Unread</a>
                    @foreach (\App\Models\ChatConversation::STATUSES as $key => $label)
                        <a href="{{ route('admin.comm.chat.index', request()->only('q') + ['status' => $key]) }}" class="rounded-full px-2.5 py-1 {{ request('status') === $key ? 'bg-ink-900 text-white' : 'bg-slate-100 text-slate-600' }}">{{ $label }} <span class="opacity-60">{{ $counts[$key] ?? 0 }}</span></a>
                    @endforeach
                </div>
            </form>
            <ul class="max-h-[70vh] flex-1 divide-y divide-slate-100 overflow-y-auto">
                @forelse ($conversations as $c)
                    <li>
                        <a href="{{ route('admin.comm.chat.show', [$c] + request()->only('q', 'status', 'unread')) }}" class="block px-4 py-3 hover:bg-slate-50 {{ $conversation?->is($c) ? 'bg-brand-50' : '' }}">
                            <div class="flex items-center justify-between gap-2">
                                <p class="truncate text-sm {{ $c->admin_unread ? 'font-bold text-ink-900' : 'font-medium text-slate-700' }}">{{ $c->displayName() }}</p>
                                <span class="shrink-0 text-[11px] text-slate-400">{{ $c->last_message_at?->diffForHumans(short: true) }}</span>
                            </div>
                            <div class="mt-1 flex items-center justify-between gap-2">
                                <p class="truncate text-xs text-slate-500">{{ $c->latestMessage?->body }}</p>
                                @if ($c->admin_unread)<span class="shrink-0 rounded-full bg-brand-600 px-1.5 text-[11px] font-bold text-white">{{ $c->admin_unread }}</span>@endif
                            </div>
                            <span class="mt-1 inline-block rounded px-1.5 py-0.5 text-[10px] font-semibold {{ $statusColors[$c->status] ?? '' }}">{{ $c->statusLabel() }}</span>
                        </a>
                    </li>
                @empty
                    <li class="p-6 text-center text-sm text-slate-500">No conversations{{ request()->hasAny(['q', 'status', 'unread']) ? ' match these filters' : ' yet' }}.</li>
                @endforelse
            </ul>
            @if ($conversations->hasPages())<div class="border-t border-slate-100 p-3">{{ $conversations->links() }}</div>@endif
        </section>

        @if ($conversation)
            <section class="card flex min-h-[70vh] flex-col overflow-hidden" data-chat-thread data-poll-url="{{ route('admin.comm.chat.poll', $conversation) }}" data-interval="{{ max(3, (int) \App\Models\Setting::get('chat_poll_seconds', 5)) * 1000 }}">
                <header class="flex flex-wrap items-start justify-between gap-3 border-b border-slate-100 p-4">
                    <div>
                        <a href="{{ route('admin.comm.chat.index') }}" class="mb-1 inline-block text-xs text-slate-500 lg:hidden">← All conversations</a>
                        <h2 class="font-semibold text-ink-900">{{ $conversation->displayName() }}</h2>
                        <p class="text-xs text-slate-500">
                            @if ($conversation->email)<a href="mailto:{{ $conversation->email }}" class="hover:underline">{{ $conversation->email }}</a> · @endif
                            @if ($conversation->phone)<a href="tel:{{ $conversation->phone }}" class="hover:underline">{{ $conversation->phone }}</a> · @endif
                            Started {{ $conversation->created_at->format('M j, Y g:i A') }}
                            @if ($conversation->page_url) · from <span class="break-all">{{ \Illuminate\Support\Str::after($conversation->page_url, '://') }}</span>@endif
                        </p>
                        <span class="mt-1 inline-block rounded px-1.5 py-0.5 text-[10px] font-semibold {{ $statusColors[$conversation->status] ?? '' }}" data-status-label>{{ $conversation->statusLabel() }}</span>
                    </div>
                    <div class="flex gap-2">
                        <form method="POST" action="{{ route('admin.comm.chat.status', $conversation) }}">
                            @csrf @method('PATCH')
                            @if ($conversation->status === 'resolved')
                                <input type="hidden" name="status" value="open"><button class="btn-secondary text-xs">Reopen</button>
                            @else
                                <input type="hidden" name="status" value="resolved"><button class="btn-secondary text-xs">Mark resolved</button>
                            @endif
                        </form>
                        @if ($conversation->status === 'resolved')
                            <form method="POST" action="{{ route('admin.comm.chat.destroy', $conversation) }}" data-confirm="Delete this conversation and all its messages? This cannot be undone.">
                                @csrf @method('DELETE')<button class="btn-danger text-xs">Delete</button>
                            </form>
                        @endif
                    </div>
                </header>
                <div class="flex-1 space-y-3 overflow-y-auto bg-slate-50 p-4" data-chat-messages data-last-id="{{ $conversation->messages->last()?->id ?? 0 }}">
                    @foreach ($conversation->messages as $m)
                        @include('admin.communication.chat._message', ['m' => $m])
                    @endforeach
                </div>
                <form method="POST" action="{{ route('admin.comm.chat.reply', $conversation) }}" class="flex items-end gap-2 border-t border-slate-100 p-3" data-chat-reply>
                    @csrf
                    <textarea name="body" rows="2" maxlength="2000" required placeholder="Type a reply… (Enter to send, Shift+Enter for a new line)" class="input flex-1 resize-none text-sm"></textarea>
                    <button class="btn-primary">Send</button>
                </form>
            </section>
        @else
            <section class="card hidden min-h-[50vh] place-items-center p-10 text-center text-sm text-slate-500 lg:grid">Select a conversation to read and reply.</section>
        @endif
    </div>
</x-layouts.app>
