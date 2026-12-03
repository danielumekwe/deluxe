<x-layouts.app title="Integration Logs">
    <x-page-header title="Integration logs" subtitle="Every notification email, SMS and WhatsApp message, with the provider's response. Accepted means the provider took the message; it is not proof of delivery. Delivered is shown only when the provider confirms it (WhatsApp webhooks).">
        <x-slot:actions>
            @if ($retryable)
                <form method="POST" action="{{ route('admin.comm.logs.retry-failed', request()->query()) }}" data-confirm="Queue {{ min($retryable, 200) }} failed/rejected notification(s) for another attempt?">
                    @csrf<button class="btn-dark">Retry {{ min($retryable, 200) }} failed</button>
                </form>
            @endif
        </x-slot:actions>
    </x-page-header>

    <form method="GET" class="card mb-6 grid gap-3 p-4 sm:grid-cols-3 lg:grid-cols-7">
        <x-form.select name="channel" :options="['email' => 'Email', 'sms' => 'SMS', 'whatsapp' => 'WhatsApp']" :value="request('channel')" placeholder="All channels" />
        <x-form.select name="status" :options="\App\Models\NotificationLog::STATUSES" :value="request('status')" placeholder="All statuses" />
        <x-form.select name="provider" :options="$providers->mapWithKeys(fn ($p) => [$p => $smsLabels[$p] ?? strtoupper($p)])->all()" :value="request('provider')" placeholder="All providers" />
        <x-form.input name="recipient" :value="request('recipient')" placeholder="Recipient" />
        <x-form.input name="from" type="date" :value="request('from')" aria-label="From date" />
        <x-form.input name="to" type="date" :value="request('to')" aria-label="To date" />
        <div class="flex gap-2"><button class="btn-primary flex-1">Filter</button>@if (request()->query())<a href="{{ route('admin.comm.logs.index') }}" class="btn-secondary">Reset</a>@endif</div>
    </form>

    <div class="card overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-100 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                <tr><th class="px-4 py-3">Time</th><th class="px-4 py-3">Channel</th><th class="px-4 py-3">Recipient</th><th class="px-4 py-3">Event / parcel</th><th class="px-4 py-3">Provider</th><th class="px-4 py-3">Status</th><th class="px-4 py-3 text-center">Tries</th><th class="px-4 py-3"></th></tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($logs as $log)
                    <tr class="align-top">
                        <td class="whitespace-nowrap px-4 py-3 text-xs text-slate-500" title="{{ $log->created_at }}">{{ $log->created_at->format('M j, g:i A') }}</td>
                        <td class="px-4 py-3 text-xs font-semibold uppercase text-slate-600">{{ $log->channel === 'whatsapp' ? 'WhatsApp' : $log->channel }}</td>
                        <td class="px-4 py-3 text-slate-700">{{ $log->recipient }}</td>
                        <td class="px-4 py-3">
                            <p class="text-slate-700">{{ $log->eventLabel() }}</p>
                            @if ($log->parcel)<a href="{{ route('parcels.show', $log->parcel) }}" class="font-mono text-xs text-brand-700 hover:underline">{{ $log->parcel->tracking_code }}</a>@endif
                        </td>
                        <td class="px-4 py-3 text-xs text-slate-600">{{ $log->provider ? ($smsLabels[$log->provider] ?? strtoupper($log->provider)) : '—' }}@if ($log->provider_message_id)<span class="block max-w-40 truncate font-mono text-slate-400" title="{{ $log->provider_message_id }}">{{ $log->provider_message_id }}</span>@endif</td>
                        <td class="px-4 py-3">
                            @include('admin.communication.logs._status')
                            @if ($log->error)<p class="mt-1 max-w-xs text-xs text-rose-700">{{ \Illuminate\Support\Str::limit($log->error, 120) }}</p>@endif
                        </td>
                        <td class="px-4 py-3 text-center text-slate-600">{{ $log->attempts }}</td>
                        <td class="whitespace-nowrap px-4 py-3 text-right text-xs">
                            <a href="{{ route('admin.comm.logs.show', $log) }}" class="font-semibold text-brand-700 hover:underline">Details</a>
                            @if ($log->canRetry())
                                <form method="POST" action="{{ route('admin.comm.logs.retry', $log) }}" class="mt-1">@csrf<button class="font-semibold text-ink-900 hover:underline">Retry</button></form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="px-4 py-10 text-center text-slate-500">No notifications{{ request()->query() ? ' match these filters' : ' have been sent yet. Configure Email, SMS or WhatsApp and enable templates to start' }}.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $logs->links() }}</div>
</x-layouts.app>
