@php($user = auth()->user())
<x-layouts.app title="Payouts">
    <x-page-header :title="$user->role === \App\Enums\Role::Rider ? 'My earnings' : 'Payout history'" :subtitle="$user->role === \App\Enums\Role::Merchant ? 'COD collected on delivered parcels, minus delivery charges, is paid out to your account.' : null">
        @if ($user->role->isOperations())
            <x-slot:actions><a href="{{ route('payouts.balances') }}" class="btn-secondary">← Balances</a></x-slot:actions>
        @endif
    </x-page-header>

    @if ($summary)
        <div class="mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($summary as $label => $value)
                <x-stat :label="$label" :value="$value" :tone="$loop->first ? 'brand' : 'slate'" />
            @endforeach
        </div>
    @endif

    <div class="mb-4 flex flex-wrap gap-2 text-sm">
        @foreach (['' => 'All', 'pending' => 'Pending', 'paid' => 'Paid'] as $v => $l)
            <a href="{{ route('payouts.index', array_filter(['status' => $v, 'type' => request('type')])) }}" class="rounded-full px-3 py-1 {{ request('status', '') === $v ? 'bg-ink-900 text-white' : 'bg-white text-slate-600 ring-1 ring-slate-200' }}">{{ $l }}</a>
        @endforeach
        @if ($user->isAdmin())
            <span class="mx-2 w-px bg-slate-200"></span>
            @foreach (['' => 'All types', 'merchant' => 'Merchants', 'rider' => 'Riders'] as $v => $l)
                <a href="{{ route('payouts.index', array_filter(['type' => $v, 'status' => request('status')])) }}" class="rounded-full px-3 py-1 {{ request('type', '') === $v ? 'bg-ink-900 text-white' : 'bg-white text-slate-600 ring-1 ring-slate-200' }}">{{ $l }}</a>
            @endforeach
        @endif
    </div>

    <div class="card overflow-hidden">
        <div class="overflow-x-auto"><table class="table">
            <thead class="bg-slate-50"><tr><th>Reference</th>@unless ($user->role === \App\Enums\Role::Merchant || $user->role === \App\Enums\Role::Rider)<th>Payee</th><th>Type</th>@endunless<th>Parcels</th><th>Method</th><th>Status</th><th class="text-right">Amount</th><th>Date</th></tr></thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($payouts as $p)
                    <tr>
                        <td><a href="{{ route('payouts.show', $p) }}" class="link font-mono text-xs">{{ $p->reference }}</a></td>
                        @unless ($user->role === \App\Enums\Role::Merchant || $user->role === \App\Enums\Role::Rider)<td>{{ $p->payeeName() }}</td><td class="capitalize">{{ $p->type }}</td>@endunless
                        <td>{{ $p->parcel_count }}</td>
                        <td>{{ \App\Models\Payout::METHODS[$p->method] ?? '—' }}</td>
                        <td><span class="rounded-full px-2 py-0.5 text-xs font-semibold {{ $p->status === 'paid' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">{{ ucfirst($p->status) }}</span></td>
                        <td class="text-right font-semibold tabular-nums">{{ money($p->amount) }}</td>
                        <td class="text-xs text-slate-500">{{ ($p->paid_at ?? $p->created_at)->format('M j, Y') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="8"><x-empty message="No payouts yet." /></td></tr>
                @endforelse
            </tbody>
        </table></div>
        @if ($payouts->hasPages())<div class="border-t border-slate-200 px-4 py-3">{{ $payouts->links() }}</div>@endif
    </div>
</x-layouts.app>
