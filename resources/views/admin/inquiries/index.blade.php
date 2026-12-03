<x-layouts.app title="Inquiries">
    <x-page-header title="Website inquiries" :subtitle="$openCount.' open'" />
    <div class="mb-4 flex gap-2 text-sm">
        <a href="{{ route('admin.inquiries.index') }}" class="rounded-full px-3 py-1 {{ request('show') !== 'resolved' ? 'bg-ink-900 text-white' : 'bg-white ring-1 ring-slate-200' }}">Open</a>
        <a href="{{ route('admin.inquiries.index', ['show' => 'resolved']) }}" class="rounded-full px-3 py-1 {{ request('show') === 'resolved' ? 'bg-ink-900 text-white' : 'bg-white ring-1 ring-slate-200' }}">Resolved</a>
    </div>
    <div class="space-y-4">
        @forelse ($inquiries as $i)
            <div class="card p-5">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <p class="font-semibold text-ink-900">{{ $i->subject }}</p>
                        <p class="text-sm text-slate-500">{{ $i->name }} · <a href="mailto:{{ $i->email }}" class="link">{{ $i->email }}</a>@if ($i->phone) · {{ $i->phone }}@endif · {{ $i->created_at->diffForHumans() }}</p>
                    </div>
                    <div class="flex gap-2">
                        <form method="POST" action="{{ route('admin.inquiries.toggle', $i) }}">@csrf @method('PATCH')<button class="btn-secondary btn-sm">{{ $i->is_resolved ? 'Reopen' : 'Mark resolved' }}</button></form>
                        <form method="POST" action="{{ route('admin.inquiries.destroy', $i) }}" data-confirm="Delete this inquiry?">@csrf @method('DELETE')<button class="btn-secondary btn-sm text-rose-700">Delete</button></form>
                    </div>
                </div>
                <p class="mt-3 whitespace-pre-line text-sm text-slate-700">{{ $i->message }}</p>
            </div>
        @empty
            <div class="card"><x-empty message="No inquiries here." /></div>
        @endforelse
    </div>
    <div class="mt-4">{{ $inquiries->links() }}</div>
</x-layouts.app>
