@php($admin = auth()->user()->isAdmin())
<form method="POST" action="{{ route('payouts.store') }}" class="card overflow-hidden" data-confirm="Create payouts for the selected {{ $type }}s?">
    @csrf
    <input type="hidden" name="type" value="{{ $type }}">
    <div class="flex items-center justify-between border-b border-slate-200 px-5 py-3">
        <h2 class="font-semibold text-ink-900">{{ $title }}</h2>
        <span class="text-sm text-slate-500">{{ $rows->count() }} with balance</span>
    </div>
    <div class="overflow-x-auto"><table class="table">
        <thead class="bg-slate-50"><tr>
            @if ($admin)<th class="w-8"><input type="checkbox" data-check-all class="rounded border-slate-300 text-brand-600" aria-label="Select all"></th>@endif
            <th>{{ $type === 'merchant' ? 'Merchant' : 'Rider' }}</th>
            <th>{{ $type === 'merchant' ? 'Payout method' : 'Branch · Rate' }}</th>
            <th class="text-right">Parcels</th><th class="text-right">Amount</th>
        </tr></thead>
        <tbody class="divide-y divide-slate-100">
            @forelse ($rows as $row)
                <tr>
                    @if ($admin)<td><input type="checkbox" name="ids[]" value="{{ $row->id }}" data-check-item class="rounded border-slate-300 text-brand-600" aria-label="Select"></td>@endif
                    <td class="font-medium text-slate-900">
                        @if ($type === 'merchant')<a href="{{ route('admin.merchants.show', $row) }}" class="link">{{ $row->business_name }}</a>@else{{ $row->name }}@endif
                    </td>
                    <td class="text-xs text-slate-500">
                        @if ($type === 'merchant'){{ \App\Models\Payout::METHODS[$row->payout_method] ?? $row->payout_method }}<br>{{ $row->payout_details }}
                        @else{{ $row->branch?->name }} · {{ $row->commissionLabel() }}@endif
                    </td>
                    <td class="text-right tabular-nums">{{ $row->unpaid_count }}</td>
                    <td class="text-right font-semibold tabular-nums">{{ money($row->unpaid_amount) }}</td>
                </tr>
            @empty
                <tr><td colspan="5"><x-empty message="All settled. No unpaid balances." /></td></tr>
            @endforelse
        </tbody>
    </table></div>
    @if ($admin && $rows->isNotEmpty())
        <div class="flex flex-wrap items-center gap-3 border-t border-slate-200 bg-slate-50 px-5 py-3">
            <input name="note" class="input w-auto flex-1 py-1.5 text-sm" placeholder="Note (optional)">
            <label class="flex items-center gap-2 text-sm text-slate-600"><input type="checkbox" name="mark_paid" value="1" class="rounded border-slate-300 text-brand-600"> Mark paid now</label>
            <button class="btn-primary btn-sm">Create payouts (<span data-selected-count>0</span>)</button>
        </div>
    @endif
</form>
