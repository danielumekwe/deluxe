<x-layouts.app title="Notifications">
    <x-page-header title="Notification log" subtitle="SMS and email messages sent to customers and merchants." />
    <div class="mb-4 flex gap-2 text-sm">@foreach (['' => 'All', 'sms' => 'SMS', 'email' => 'Email'] as $v => $l)<a href="{{ route('admin.notifications', array_filter(['channel' => $v])) }}" class="rounded-full px-3 py-1 {{ request('channel', '') === $v ? 'bg-ink-900 text-white' : 'bg-white ring-1 ring-slate-200' }}">{{ $l }}</a>@endforeach</div>
    <div class="card overflow-hidden"><div class="overflow-x-auto"><table class="table">
        <thead class="bg-slate-50"><tr><th>When</th><th>Channel</th><th>Recipient</th><th>Parcel</th><th>Message</th><th>Status</th></tr></thead>
        <tbody class="divide-y divide-slate-100">
            @forelse ($logs as $l)
                <tr><td class="whitespace-nowrap text-xs text-slate-500">{{ $l->created_at->format('M j, g:i A') }}</td><td class="uppercase text-xs">{{ $l->channel }}</td><td class="text-xs">{{ $l->recipient }}</td>
                <td>@if ($l->parcel)<a href="{{ route('parcels.show', $l->parcel) }}" class="link font-mono text-xs">{{ $l->parcel->tracking_code }}</a>@endif</td>
                <td class="text-xs">{{ $l->message }}</td><td class="text-xs">{{ $l->status }}</td></tr>
            @empty
                <tr><td colspan="6"><x-empty message="No notifications sent yet." /></td></tr>
            @endforelse
        </tbody></table></div>
        @if ($logs->hasPages())<div class="border-t border-slate-200 px-4 py-3">{{ $logs->links() }}</div>@endif
    </div>
</x-layouts.app>
