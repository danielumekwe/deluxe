<x-layouts.app title="Branches">
    <x-page-header title="Branches" subtitle="Hubs that handle pickups, sorting and last-mile delivery.">
        <x-slot:actions><a href="{{ route('admin.branches.create') }}" class="btn-primary">+ New branch</a></x-slot:actions>
    </x-page-header>
    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        @foreach ($branches as $b)
            <div class="card p-5">
                <div class="flex items-start justify-between">
                    <div>
                        <p class="font-semibold text-ink-900">{{ $b->name }} <span class="ml-1 rounded bg-slate-100 px-1.5 text-xs text-slate-600">{{ $b->code }}</span></p>
                        <p class="text-sm text-slate-500">{{ $b->address }}</p>
                        <p class="text-sm text-slate-500">{{ $b->phone }}</p>
                    </div>
                    @unless ($b->is_active)<span class="rounded-full bg-slate-200 px-2 py-0.5 text-xs font-semibold text-slate-600">Inactive</span>@endunless
                </div>
                <dl class="mt-4 grid grid-cols-4 gap-2 text-center text-xs">
                    <div class="rounded-lg bg-slate-50 p-2"><dt class="text-slate-500">Active</dt><dd class="text-lg font-bold text-ink-900">{{ $b->active_count }}</dd></div>
                    <div class="rounded-lg bg-slate-50 p-2"><dt class="text-slate-500">Riders</dt><dd class="text-lg font-bold text-ink-900">{{ $b->rider_count }}</dd></div>
                    <div class="rounded-lg bg-slate-50 p-2"><dt class="text-slate-500">Staff</dt><dd class="text-lg font-bold text-ink-900">{{ $b->staff_count }}</dd></div>
                    <div class="rounded-lg bg-slate-50 p-2"><dt class="text-slate-500">Merchants</dt><dd class="text-lg font-bold text-ink-900">{{ $b->merchants_count }}</dd></div>
                </dl>
                <div class="mt-4 flex gap-2">
                    <a href="{{ route('parcels.index', ['branch_id' => $b->id]) }}" class="btn-secondary btn-sm">Parcels</a>
                    <a href="{{ route('admin.users.index', ['branch_id' => $b->id]) }}" class="btn-secondary btn-sm">People</a>
                    <a href="{{ route('admin.branches.edit', $b) }}" class="btn-secondary btn-sm">Edit</a>
                    <form method="POST" action="{{ route('admin.branches.destroy', $b) }}" data-confirm="Delete or deactivate {{ $b->name }}?" class="ml-auto">@csrf @method('DELETE')<button class="btn-secondary btn-sm text-rose-700">Remove</button></form>
                </div>
            </div>
        @endforeach
    </div>
</x-layouts.app>
