<x-layouts.app title="Notification details">
    <x-page-header :title="($log->channel === 'whatsapp' ? 'WhatsApp' : strtoupper($log->channel)).' to '.$log->recipient" :subtitle="$log->eventLabel().' · '.$log->created_at->format('M j, Y g:i:s A')">
        <x-slot:actions>
            <a href="{{ route('admin.comm.logs.index') }}" class="btn-secondary">Back to logs</a>
            @if ($log->canRetry())
                <form method="POST" action="{{ route('admin.comm.logs.retry', $log) }}">@csrf<button class="btn-dark">Retry</button></form>
            @endif
        </x-slot:actions>
    </x-page-header>
    <div class="grid gap-6 lg:grid-cols-3">
        <section class="card p-6 text-sm lg:col-span-1">
            <dl class="space-y-3">
                <div><dt class="text-xs text-slate-500">Status</dt><dd>@include('admin.communication.logs._status')</dd></div>
                @if ($log->status === 'accepted')<p class="text-xs text-slate-500">Accepted by the provider. Final delivery is not confirmed (no delivery report received).</p>@endif
                @if ($log->delivered_at)<div><dt class="text-xs text-slate-500">Delivery confirmed at</dt><dd>{{ $log->delivered_at->format('M j, Y g:i:s A') }}</dd></div>@endif
                <div><dt class="text-xs text-slate-500">Provider</dt><dd>{{ $log->provider ? strtoupper($log->provider) : '—' }}</dd></div>
                <div><dt class="text-xs text-slate-500">Provider message ID</dt><dd class="break-all font-mono text-xs">{{ $log->provider_message_id ?: '—' }}</dd></div>
                <div><dt class="text-xs text-slate-500">Attempts</dt><dd>{{ $log->attempts }}</dd></div>
                <div><dt class="text-xs text-slate-500">Accepted at</dt><dd>{{ $log->sent_at?->format('M j, Y g:i:s A') ?? '—' }}</dd></div>
                <div><dt class="text-xs text-slate-500">Parcel</dt><dd>@if ($log->parcel)<a href="{{ route('parcels.show', $log->parcel) }}" class="font-mono text-brand-700 hover:underline">{{ $log->parcel->tracking_code }}</a>@else — @endif</dd></div>
                @if ($log->error)<div><dt class="text-xs text-slate-500">Error</dt><dd class="text-rose-700">{{ $log->error }}</dd></div>@endif
                @if ($log->response)<div><dt class="text-xs text-slate-500">Provider response (summary)</dt><dd class="break-words text-xs text-slate-700">{{ $log->response }}</dd></div>@endif
            </dl>
        </section>
        <section class="card overflow-hidden lg:col-span-2">
            <h2 class="border-b border-slate-100 px-5 py-3 font-semibold text-ink-900">Message</h2>
            @if ($log->subject)<p class="px-5 pt-3 text-sm">{{ $log->channel === 'whatsapp' ? 'Template' : 'Subject' }}: <strong>{{ $log->subject }}</strong></p>@endif
            @if ($log->channel === 'email' && $log->message)
                <iframe sandbox="" title="Email content" srcdoc="{{ (new \App\Mail\TemplatedMail((string) $log->subject, $log->message))->render() }}" class="mt-3 h-[32rem] w-full border-0 bg-slate-100"></iframe>
            @else
                <p class="whitespace-pre-line p-5 text-sm text-slate-800">{{ $log->displayMessage() ?? '—' }}</p>
            @endif
        </section>
    </div>
</x-layouts.app>
