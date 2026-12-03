<div class="flex {{ $m->sender === 'customer' ? 'justify-start' : ($m->sender === 'system' ? 'justify-center' : 'justify-end') }}" data-message-id="{{ $m->id }}">
    @if ($m->sender === 'system')
        <p class="max-w-md rounded-lg bg-slate-100 px-3 py-1.5 text-center text-xs text-slate-500">Auto-reply: {{ $m->body }}</p>
    @else
        <div class="max-w-[75%]">
            <div class="whitespace-pre-line break-words rounded-2xl px-4 py-2 text-sm {{ $m->sender === 'customer' ? 'rounded-bl-sm bg-white text-slate-800 ring-1 ring-slate-200' : 'rounded-br-sm bg-brand-600 text-white' }}">{{ $m->body }}</div>
            <p class="mt-1 px-1 text-[11px] text-slate-400 {{ $m->sender === 'agent' ? 'text-right' : '' }}">
                {{ $m->sender === 'agent' ? ($m->user?->name ?? 'Agent') : 'Customer' }} · <time datetime="{{ $m->created_at->toIso8601String() }}" title="{{ $m->created_at->format('M j, Y g:i A') }}">{{ $m->created_at->format('M j, g:i A') }}</time>
                @if ($m->sender === 'agent') · {{ $m->read_at ? 'Seen' : 'Sent' }}@endif
            </p>
        </div>
    @endif
</div>
