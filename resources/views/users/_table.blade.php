<div class="card overflow-hidden">
    <div class="overflow-x-auto"><table class="table">
        <thead class="bg-slate-50"><tr><th>Name</th><th>Role</th><th>Contact</th><th>Assignment</th><th>Status</th><th></th></tr></thead>
        <tbody class="divide-y divide-slate-100">
            @forelse ($users as $u)
                <tr>
                    <td class="font-medium text-slate-900">{{ $u->name }}</td>
                    <td>{{ $u->role->label() }}@if ($u->role === \App\Enums\Role::Rider)<p class="text-xs text-slate-500">{{ $u->commissionLabel() }} · {{ $u->rider_parcels_count ?? 0 }} parcels</p>@endif</td>
                    <td class="text-xs">{{ $u->email }}<br><span class="text-slate-500">{{ $u->phone }}</span></td>
                    <td class="text-xs text-slate-600">{{ $u->branch?->name ?? $u->merchant?->business_name ?? 'Head office' }}</td>
                    <td><span class="rounded-full px-2 py-0.5 text-xs font-semibold {{ $u->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-600' }}">{{ $u->is_active ? 'Active' : 'Inactive' }}</span></td>
                    <td class="whitespace-nowrap text-right">
                        <a href="{{ route($editRoute, $u) }}" class="btn-secondary btn-sm">Edit</a>
                        @if ($u->id !== auth()->id())
                            <form method="POST" action="{{ route($deleteRoute, $u) }}" class="inline" data-confirm="Remove {{ $u->name }}?">@csrf @method('DELETE')<button class="btn-secondary btn-sm text-rose-700">Remove</button></form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6"><x-empty message="No accounts yet." /></td></tr>
            @endforelse
        </tbody>
    </table></div>
    @if (method_exists($users, 'links') && $users->hasPages())<div class="border-t border-slate-200 px-4 py-3">{{ $users->links() }}</div>@endif
</div>
