@php($admin = auth()->user()->isAdmin())
<x-layouts.app :title="$payout->reference">
    <x-page-header :title="'Payout '.$payout->reference" :subtitle="ucfirst($payout->type).' payout to '.$payout->payeeName()">
        <x-slot:actions>
            <span class="rounded-full px-3 py-1 text-sm font-semibold {{ $payout->status === 'paid' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">{{ ucfirst($payout->status) }}</span>
            <button onclick="window.print()" class="btn-secondary no-print">Print statement</button>
        </x-slot:actions>
    </x-page-header>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="card overflow-hidden lg:col-span-2">
            <div class="overflow-x-auto"><table class="table">
                <thead class="bg-slate-50"><tr><th>Parcel</th><th>Delivered</th>
                    @if ($payout->type === 'merchant')<th class="text-right">COD</th><th class="text-right">Charge</th><th class="text-right">Net</th>
                    @else<th>Merchant</th><th class="text-right">Charge</th><th class="text-right">Commission</th>@endif
                </tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($parcels as $p)
                        <tr>
                            <td><a href="{{ route('parcels.show', $p) }}" class="link font-mono text-xs">{{ $p->tracking_code }}</a></td>
                            <td class="text-xs text-slate-500">{{ $p->delivered_at?->format('M j, Y') }}</td>
                            @if ($payout->type === 'merchant')
                                <td class="text-right tabular-nums">{{ money($p->cod_amount) }}</td><td class="text-right tabular-nums">−{{ money($p->delivery_charge) }}</td><td class="text-right font-medium tabular-nums">{{ money($p->merchantNet()) }}</td>
                            @else
                                <td>{{ $p->merchant->business_name }}</td><td class="text-right tabular-nums">{{ money($p->delivery_charge) }}</td><td class="text-right font-medium tabular-nums">{{ money($p->rider_commission) }}</td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
                <tfoot class="bg-slate-50 text-sm font-semibold"><tr><td colspan="{{ $payout->type === 'merchant' ? 4 : 4 }}" class="px-4 py-3">Total ({{ $parcels->count() }} parcels)</td><td class="px-4 py-3 text-right tabular-nums">{{ money($payout->amount) }}</td></tr></tfoot>
            </table></div>
        </div>
        <div class="space-y-6">
            <section class="card p-6 text-sm">
                <p class="text-slate-500">Amount</p>
                <p class="text-3xl font-bold text-ink-900">{{ money($payout->amount) }}</p>
                <dl class="mt-4 grid grid-cols-2 gap-y-2">
                    <dt class="text-slate-500">Payee</dt><dd class="text-right">{{ $payout->payeeName() }}</dd>
                    @if ($payout->merchant)<dt class="text-slate-500">Account</dt><dd class="text-right">{{ $payout->merchant->payout_details ?: '—' }}</dd>@endif
                    <dt class="text-slate-500">Method</dt><dd class="text-right">{{ \App\Models\Payout::METHODS[$payout->method] ?? '—' }}</dd>
                    <dt class="text-slate-500">Created</dt><dd class="text-right">{{ $payout->created_at->format('M j, Y') }}@if ($payout->creator)<br><span class="text-xs text-slate-400">{{ $payout->creator->name }}</span>@endif</dd>
                    @if ($payout->paid_at)
                        <dt class="text-slate-500">Paid</dt><dd class="text-right">{{ $payout->paid_at->format('M j, Y') }}@if ($payout->payer)<br><span class="text-xs text-slate-400">{{ $payout->payer->name }}</span>@endif</dd>
                        <dt class="text-slate-500">Transaction</dt><dd class="text-right font-mono text-xs">{{ $payout->transaction_ref ?: '—' }}</dd>
                    @endif
                    @if ($payout->note)<dt class="text-slate-500">Note</dt><dd class="text-right">{{ $payout->note }}</dd>@endif
                </dl>
            </section>
            @if ($admin && $payout->status === 'pending')
                <form method="POST" action="{{ route('payouts.paid', $payout) }}" class="card no-print space-y-3 p-6">
                    @csrf
                    <h2 class="font-semibold text-ink-900">Record payment</h2>
                    <x-form.select name="method" label="Method" :options="\App\Models\Payout::METHODS" :value="$payout->method" />
                    <x-form.input name="transaction_ref" label="Transaction reference" placeholder="Bank / wallet reference" />
                    <button class="btn-primary w-full">Mark as paid</button>
                </form>
                <form method="POST" action="{{ route('payouts.destroy', $payout) }}" class="no-print" data-confirm="Cancel this payout? Its parcels go back to the unpaid balance.">
                    @csrf @method('DELETE')
                    <button class="btn-secondary w-full text-rose-700">Cancel payout</button>
                </form>
            @endif
        </div>
    </div>
</x-layouts.app>
