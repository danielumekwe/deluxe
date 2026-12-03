@php($admin = auth()->user()->isAdmin())
<x-layouts.app title="Payouts">
    <x-page-header :title="$admin ? 'Payout management' : 'Rider payments'" :subtitle="$admin ? 'Settle merchant earnings and rider commissions. Select payees to create payouts in bulk.' : 'Commission owed to riders in your branch. Payouts are processed by the head office.'">
        <x-slot:actions><a href="{{ route('payouts.index') }}" class="btn-secondary">Payout history</a></x-slot:actions>
    </x-page-header>

    <div class="mb-6 grid gap-4 sm:grid-cols-3">
        @if ($admin)<x-stat label="Owed to merchants" :value="money($merchants->sum('unpaid_amount'))" :hint="$merchants->sum('unpaid_count').' delivered parcels'" tone="brand" />@endif
        <x-stat label="Owed to riders" :value="money($riders->sum('unpaid_amount'))" :hint="$riders->sum('unpaid_count').' deliveries'" tone="blue" />
        <x-stat label="Pending payouts" :value="money($pending->sum('amount'))" :hint="$pending->count().' created, not yet paid'" tone="amber" />
    </div>

    @if ($pending->isNotEmpty())
        <section class="card mb-6 overflow-hidden">
            <h2 class="border-b border-slate-200 px-5 py-3 font-semibold text-ink-900">Awaiting payment</h2>
            <div class="overflow-x-auto"><table class="table">
                <thead class="bg-slate-50"><tr><th>Reference</th><th>Payee</th><th>Type</th><th>Parcels</th><th class="text-right">Amount</th><th>Created</th>@if ($admin)<th></th>@endif</tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($pending as $p)
                        <tr>
                            <td><a href="{{ route('payouts.show', $p) }}" class="link font-mono text-xs">{{ $p->reference }}</a></td>
                            <td>{{ $p->payeeName() }}</td><td class="capitalize">{{ $p->type }}</td><td>{{ $p->parcel_count }}</td>
                            <td class="text-right font-semibold tabular-nums">{{ money($p->amount) }}</td>
                            <td class="text-xs text-slate-500">{{ $p->created_at->diffForHumans() }}</td>
                            @if ($admin)<td class="text-right"><a href="{{ route('payouts.show', $p) }}" class="btn-dark btn-sm">Record payment</a></td>@endif
                        </tr>
                    @endforeach
                </tbody>
            </table></div>
        </section>
    @endif

    <div class="grid gap-6 {{ $admin ? 'xl:grid-cols-2' : '' }}">
        @if ($admin)
            @include('payouts._balance-table', ['type' => 'merchant', 'title' => 'Merchant balances', 'rows' => $merchants])
        @endif
        @include('payouts._balance-table', ['type' => 'rider', 'title' => 'Rider commissions', 'rows' => $riders])
    </div>

    @if ($recent->isNotEmpty())
        <section class="card mt-6 overflow-hidden">
            <h2 class="border-b border-slate-200 px-5 py-3 font-semibold text-ink-900">Recently paid</h2>
            <ul class="divide-y divide-slate-100 text-sm">
                @foreach ($recent as $p)
                    <li class="flex items-center justify-between px-5 py-3">
                        <span><a href="{{ route('payouts.show', $p) }}" class="link font-mono text-xs">{{ $p->reference }}</a> · {{ $p->payeeName() }}</span>
                        <span class="text-slate-500">{{ $p->paid_at->format('M j') }} · <b class="text-ink-900">{{ money($p->amount) }}</b></span>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif
</x-layouts.app>
