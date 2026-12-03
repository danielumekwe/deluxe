<x-layouts.app title="Merchants">
    <x-page-header title="Merchants" :subtitle="$merchants->total().' businesses shipping with you'">
        <x-slot:actions><a href="{{ route('admin.merchants.create') }}" class="btn-primary">+ New merchant</a></x-slot:actions>
    </x-page-header>
    <form class="mb-4 flex max-w-md gap-2"><input name="q" value="{{ request('q') }}" class="input" placeholder="Search business, contact, email"><button class="btn-dark">Search</button></form>
    <div class="card overflow-hidden"><div class="overflow-x-auto"><table class="table">
        <thead class="bg-slate-50"><tr><th>Business</th><th>Contact</th><th>Branch</th><th>Rate</th><th class="text-right">Parcels</th><th class="text-right">Active</th><th>Status</th></tr></thead>
        <tbody class="divide-y divide-slate-100">
            @forelse ($merchants as $m)
                <tr>
                    <td><a href="{{ route('admin.merchants.show', $m) }}" class="link">{{ $m->business_name }}</a></td>
                    <td>{{ $m->contact_name }}<p class="text-xs text-slate-500">{{ $m->email }} · {{ $m->phone }}</p></td>
                    <td>{{ $m->branch?->name ?? '—' }}</td>
                    <td class="text-xs">{{ $m->delivery_charge ? money($m->delivery_charge).' custom' : 'Standard' }}</td>
                    <td class="text-right">{{ $m->parcels_count }}</td><td class="text-right">{{ $m->active_count }}</td>
                    <td><span class="rounded-full px-2 py-0.5 text-xs font-semibold {{ $m->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-600' }}">{{ $m->is_active ? 'Active' : 'Inactive' }}</span></td>
                </tr>
            @empty
                <tr><td colspan="7"><x-empty message="No merchants found." /></td></tr>
            @endforelse
        </tbody>
    </table></div>
    @if ($merchants->hasPages())<div class="border-t border-slate-200 px-4 py-3">{{ $merchants->links() }}</div>@endif
    </div>
</x-layouts.app>
