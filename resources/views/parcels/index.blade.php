@php($user = auth()->user())
@php($isRider = $user->role === \App\Enums\Role::Rider)
@php($ops = $user->role->isOperations())
<x-layouts.app :title="$isRider ? 'My Deliveries' : 'Parcels'">
    <x-page-header :title="$isRider ? 'My Deliveries' : 'Parcels'" :subtitle="$parcels->total().' parcels match your filters'">
        <x-slot:actions>
            <a href="{{ route('parcels.export', request()->query()) }}" class="btn-secondary">Export CSV</a>
            @can('create', \App\Models\Parcel::class)
                <a href="{{ route('parcels.import') }}" class="btn-secondary">Bulk import</a>
                <a href="{{ route('parcels.create') }}" class="btn-primary">+ New parcel</a>
            @endcan
        </x-slot:actions>
    </x-page-header>

    {{-- Status tabs --}}
    @php($tabs = ['' => 'All', 'active' => 'Active'] + \App\Enums\ParcelStatus::options())
    <div class="mb-4 flex gap-1 overflow-x-auto border-b border-slate-200">
        @foreach ($tabs as $value => $label)
            @php($n = $value === '' ? $counts->sum() : ($value === 'active' ? $counts->only(array_map(fn ($s) => $s->value, \App\Enums\ParcelStatus::active()))->sum() : ($counts[$value] ?? 0)))
            @php($current = (string) request('status') === (string) $value)
            <a href="{{ route('parcels.index', array_merge(request()->except('status', 'page'), $value === '' ? [] : ['status' => $value])) }}"
               class="-mb-px whitespace-nowrap border-b-2 px-3 py-2 text-sm font-medium {{ $current ? 'border-brand-600 text-brand-700' : 'border-transparent text-slate-500 hover:text-slate-800' }}">
                {{ $label }} <span class="ml-1 rounded-full bg-slate-100 px-1.5 text-xs text-slate-600">{{ $n }}</span>
            </a>
        @endforeach
    </div>

    {{-- Filters --}}
    <form class="card mb-4 grid gap-3 p-4 sm:grid-cols-2 lg:grid-cols-6">
        @if (request('status'))<input type="hidden" name="status" value="{{ request('status') }}">@endif
        <input name="q" value="{{ request('q') }}" class="input lg:col-span-2" placeholder="Code, recipient, phone, order ref…">
        @if ($filters['merchants']->isNotEmpty())
            <select name="merchant_id" class="input"><option value="">All merchants</option>
                @foreach ($filters['merchants'] as $id => $name)<option value="{{ $id }}" @selected(request('merchant_id') == $id)>{{ $name }}</option>@endforeach
            </select>
        @endif
        @if ($filters['branches']->isNotEmpty())
            <select name="branch_id" class="input"><option value="">All branches</option>
                @foreach ($filters['branches'] as $id => $name)<option value="{{ $id }}" @selected(request('branch_id') == $id)>{{ $name }}</option>@endforeach
            </select>
        @endif
        @if ($ops)
            <select name="rider_id" class="input"><option value="">Any rider</option><option value="none" @selected(request('rider_id') === 'none')>Unassigned</option>
                @foreach ($riders as $r)<option value="{{ $r->id }}" @selected(request('rider_id') == $r->id)>{{ $r->name }}</option>@endforeach
            </select>
        @endif
        <input type="date" name="from" value="{{ request('from') }}" class="input" title="Created from">
        <input type="date" name="to" value="{{ request('to') }}" class="input" title="Created to">
        <div class="flex gap-2">
            <button class="btn-dark flex-1">Filter</button>
            <a href="{{ route('parcels.index') }}" class="btn-secondary">Reset</a>
        </div>
    </form>

    <form method="POST" action="{{ route('parcels.bulk') }}" class="card overflow-hidden">
        @csrf
        <div data-bulk-bar class="hidden flex flex-wrap items-center gap-3 border-b border-slate-200 bg-brand-50 px-4 py-3 text-sm">
            <span class="font-semibold text-brand-700"><span data-selected-count>0</span> selected</span>
            <button name="action" value="labels" formtarget="_blank" class="btn-secondary btn-sm">Print labels</button>
            @if ($ops)
                <span class="h-5 w-px bg-brand-200"></span>
                <select name="rider_id" class="input w-auto py-1.5 text-xs"><option value="">Assign rider…</option>
                    @foreach ($riders as $r)<option value="{{ $r->id }}">{{ $r->name }}{{ $user->isAdmin() ? ' · '.$r->branch?->code : '' }}</option>@endforeach
                </select>
                <button name="action" value="assign" class="btn-dark btn-sm">Assign</button>
                <span class="h-5 w-px bg-brand-200"></span>
                <select name="event" class="input w-auto py-1.5 text-xs"><option value="">Record event…</option>
                    <optgroup label="Move parcel to">
                        @foreach (\App\Enums\ParcelStatus::cases() as $s)@if ($s !== \App\Enums\ParcelStatus::Pending)<option value="status:{{ $s->value }}">{{ $s->label() }}</option>@endif @endforeach
                    </optgroup>
                    @if ($customStatuses->isNotEmpty())
                        <optgroup label="Add tracking update">
                            @foreach ($customStatuses as $c)<option value="update:{{ $c->id }}">{{ $c->name }}</option>@endforeach
                        </optgroup>
                    @endif
                </select>
                <input name="location" class="input w-40 py-1.5 text-xs" placeholder="Location (optional)">
                <button name="action" value="status" class="btn-dark btn-sm">Update</button>
            @endif
        </div>
        <div class="overflow-x-auto">
            <table class="table">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="w-8"><input type="checkbox" data-check-all class="rounded border-slate-300 text-brand-600" aria-label="Select all"></th>
                        <th>Tracking</th>
                        <th>Recipient</th>
                        @unless ($user->role->isMerchant())<th>Merchant</th>@endunless
                        <th>Status</th>
                        @if (! $isRider)<th>Rider</th>@endif
                        <th class="text-right">COD</th>
                        <th class="text-right">Charge</th>
                        <th>Created</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($parcels as $parcel)
                        <tr>
                            <td><input type="checkbox" name="ids[]" value="{{ $parcel->id }}" data-check-item class="rounded border-slate-300 text-brand-600" aria-label="Select {{ $parcel->tracking_code }}"></td>
                            <td>
                                <a href="{{ route('parcels.show', $parcel) }}" class="link font-mono text-xs">{{ $parcel->tracking_code }}</a>
                                @if ($parcel->merchant_reference)<p class="text-xs text-slate-400">{{ $parcel->merchant_reference }}</p>@endif
                            </td>
                            <td>
                                <p class="font-medium text-slate-900">{{ $parcel->recipient_name }}</p>
                                <p class="text-xs text-slate-500">{{ $parcel->recipient_phone }} · {{ $parcel->recipient_city }}</p>
                            </td>
                            @unless ($user->role->isMerchant())<td class="whitespace-nowrap">{{ $parcel->merchant->business_name }}@if ($user->isAdmin())<p class="text-xs text-slate-400">{{ $parcel->branch?->name }}</p>@endif</td>@endunless
                            <td><x-status-badge :status="$parcel->status" /></td>
                            @if (! $isRider)<td class="whitespace-nowrap text-slate-600">{{ $parcel->rider?->name ?? '—' }}</td>@endif
                            <td class="text-right tabular-nums">{{ money($parcel->cod_amount) }}</td>
                            <td class="text-right tabular-nums">{{ money($parcel->delivery_charge) }}</td>
                            <td class="whitespace-nowrap text-xs text-slate-500">{{ $parcel->created_at->format('M j, g:i A') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="9"><x-empty message="No parcels match these filters." /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($parcels->hasPages())<div class="border-t border-slate-200 px-4 py-3">{{ $parcels->links() }}</div>@endif
    </form>
</x-layouts.app>
