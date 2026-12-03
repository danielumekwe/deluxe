<x-layouts.app :title="$merchant->business_name">
    <x-page-header :title="$merchant->business_name" :subtitle="$merchant->contact_name.' · '.($merchant->branch?->name ?? 'No branch')">
        <x-slot:actions>
            <a href="{{ route('parcels.create', ['merchant_id' => $merchant->id]) }}" class="btn-secondary">+ Parcel</a>
            <a href="{{ route('parcels.index', ['merchant_id' => $merchant->id]) }}" class="btn-secondary">All parcels</a>
            <a href="{{ route('admin.merchants.edit', $merchant) }}" class="btn-dark">Edit</a>
        </x-slot:actions>
    </x-page-header>
    <div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
        @foreach ($stats as $label => $value)<x-stat :label="$label" :value="$value" />@endforeach
        <x-stat label="Unpaid balance" :value="money($unpaid)" tone="brand" :href="route('payouts.balances')" />
    </div>
    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <section class="card overflow-hidden">
                <h2 class="border-b border-slate-200 px-5 py-3 font-semibold text-ink-900">Recent parcels</h2>
                <table class="table"><tbody class="divide-y divide-slate-100">
                    @forelse ($recent as $p)
                        <tr><td><a href="{{ route('parcels.show', $p) }}" class="link font-mono text-xs">{{ $p->tracking_code }}</a></td><td>{{ $p->recipient_name }}</td><td><x-status-badge :status="$p->status" /></td><td class="text-right tabular-nums">{{ money($p->cod_amount) }}</td></tr>
                    @empty
                        <tr><td><x-empty message="No parcels yet." /></td></tr>
                    @endforelse
                </tbody></table>
            </section>
            <section class="card overflow-hidden">
                <h2 class="border-b border-slate-200 px-5 py-3 font-semibold text-ink-900">Payouts</h2>
                <table class="table"><tbody class="divide-y divide-slate-100">
                    @forelse ($payouts as $p)
                        <tr><td><a href="{{ route('payouts.show', $p) }}" class="link font-mono text-xs">{{ $p->reference }}</a></td><td>{{ $p->parcel_count }} parcels</td><td class="capitalize">{{ $p->status }}</td><td class="text-right font-semibold tabular-nums">{{ money($p->amount) }}</td><td class="text-xs text-slate-500">{{ ($p->paid_at ?? $p->created_at)->format('M j, Y') }}</td></tr>
                    @empty
                        <tr><td><x-empty message="No payouts yet." /></td></tr>
                    @endforelse
                </tbody></table>
            </section>
        </div>
        <div class="space-y-6">
            <section class="card p-5 text-sm">
                <h2 class="font-semibold text-ink-900">Details</h2>
                <dl class="mt-3 space-y-2">
                    <div><dt class="text-slate-500">Email / phone</dt><dd>{{ $merchant->email ?? '—' }} · {{ $merchant->phone ?? '—' }}</dd></div>
                    <div><dt class="text-slate-500">Pickup address</dt><dd>{{ $merchant->address ?? '—' }}</dd></div>
                    <div><dt class="text-slate-500">Rate</dt><dd>{{ $merchant->delivery_charge ? money($merchant->delivery_charge).' base (custom)' : 'Standard' }}</dd></div>
                    <div><dt class="text-slate-500">Payout</dt><dd>{{ \App\Models\Payout::METHODS[$merchant->payout_method] ?? '' }} · {{ $merchant->payout_details }}</dd></div>
                </dl>
            </section>
            <section class="card p-5 text-sm">
                <h2 class="font-semibold text-ink-900">Logins</h2>
                <ul class="mt-3 space-y-2">
                    @foreach ($merchant->users as $u)
                        <li class="flex justify-between"><span>{{ $u->name }}<br><span class="text-xs text-slate-500">{{ $u->email }}</span></span><span class="text-xs text-slate-500">{{ $u->role->label() }}</span></li>
                    @endforeach
                </ul>
                <a href="{{ route('admin.users.create', ['role' => 'merchant_staff']) }}" class="btn-secondary btn-sm mt-3">+ Add login</a>
            </section>
        </div>
    </div>
</x-layouts.app>
