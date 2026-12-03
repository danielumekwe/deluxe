<x-layouts.app title="Reports">
    <x-page-header title="Financial reports" :subtitle="$from->format('M j, Y').' – '.$to->format('M j, Y')">
        <x-slot:actions>
            <a href="{{ route('admin.reports', request()->query() + ['export' => 'csv']) }}" class="btn-secondary">Export CSV</a>
            <button onclick="window.print()" class="btn-secondary no-print">Print</button>
        </x-slot:actions>
    </x-page-header>
    <form class="card no-print mb-6 grid gap-3 p-4 sm:grid-cols-4">
        <input type="date" name="from" value="{{ $from->toDateString() }}" class="input">
        <input type="date" name="to" value="{{ $to->toDateString() }}" class="input">
        <select name="branch_id" class="input"><option value="">All branches</option>@foreach ($branchOptions as $id => $n)<option value="{{ $id }}" @selected(request('branch_id') == $id)>{{ $n }}</option>@endforeach</select>
        <button class="btn-dark">Run report</button>
    </form>
    <div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
        @foreach ($summary as $label => $value)<x-stat :label="$label" :value="$value" />@endforeach
    </div>
    <section class="card mb-6 p-5"><h2 class="font-semibold text-ink-900">Daily revenue</h2><div class="mt-4 h-64"><canvas data-chart="{{ json_encode($chart) }}"></canvas></div></section>
    <div class="grid gap-6 xl:grid-cols-3">
        <section class="card overflow-hidden"><h2 class="border-b border-slate-200 px-5 py-3 font-semibold">By branch</h2><table class="table">
            <thead class="bg-slate-50"><tr><th>Branch</th><th class="text-right">Delivered</th><th class="text-right">Revenue</th><th class="text-right">Commission</th></tr></thead>
            <tbody class="divide-y divide-slate-100">@foreach ($branches as $b)<tr><td>{{ $b->branch->name }}</td><td class="text-right">{{ $b->delivered }}</td><td class="text-right">{{ money($b->revenue) }}</td><td class="text-right">{{ money($b->commission) }}</td></tr>@endforeach</tbody></table></section>
        <section class="card overflow-hidden"><h2 class="border-b border-slate-200 px-5 py-3 font-semibold">By merchant</h2><table class="table">
            <thead class="bg-slate-50"><tr><th>Merchant</th><th class="text-right">Delivered</th><th class="text-right">COD</th><th class="text-right">Charges</th></tr></thead>
            <tbody class="divide-y divide-slate-100">@foreach ($merchants as $m)<tr><td>{{ $m->merchant->business_name }}</td><td class="text-right">{{ $m->c }}</td><td class="text-right">{{ money($m->cod) }}</td><td class="text-right">{{ money($m->rev) }}</td></tr>@endforeach</tbody></table></section>
        <section class="card overflow-hidden"><h2 class="border-b border-slate-200 px-5 py-3 font-semibold">By rider</h2><table class="table">
            <thead class="bg-slate-50"><tr><th>Rider</th><th class="text-right">Delivered</th><th class="text-right">Commission</th></tr></thead>
            <tbody class="divide-y divide-slate-100">@foreach ($riders as $r)<tr><td>{{ $r->rider->name }}<p class="text-xs text-slate-500">{{ $r->rider->branch?->name }}</p></td><td class="text-right">{{ $r->c }}</td><td class="text-right">{{ money($r->comm) }}</td></tr>@endforeach</tbody></table></section>
    </div>
</x-layouts.app>
