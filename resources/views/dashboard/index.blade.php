@php($user = auth()->user())
@php($on = fn ($k) => in_array($k, $enabled, true))
<x-layouts.app title="Dashboard">
    <x-page-header :title="'Good '.(now()->hour < 12 ? 'morning' : (now()->hour < 17 ? 'afternoon' : 'evening')).', '.str($user->name)->before(' ')" :subtitle="$user->role->panel().' · '.now()->format('l, F j')">
        <x-slot:actions>
            <details class="relative">
                <summary class="btn-secondary list-none">Customize</summary>
                <form method="POST" action="{{ route('dashboard.widgets') }}" class="card absolute right-0 z-20 mt-2 w-64 space-y-2 p-4">
                    @csrf @method('PUT')
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Show widgets</p>
                    @foreach ($available as $key => $label)
                        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="widgets[]" value="{{ $key }}" @checked($on($key)) class="rounded border-slate-300 text-brand-600"> {{ $label }}</label>
                    @endforeach
                    <button class="btn-primary btn-sm mt-2 w-full">Save</button>
                </form>
            </details>
            @can('create', \App\Models\Parcel::class)<a href="{{ route('parcels.create') }}" class="btn-primary">+ New parcel</a>@endcan
        </x-slot:actions>
    </x-page-header>

    @if ($enabled === [])
        <div class="card"><x-empty message="All widgets are hidden. Use Customize to choose what to show." /></div>
    @endif

    @if ($on('stats'))
        <div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            @foreach ($stats as [$label, $value, $hint, $tone, $href])
                <x-stat :label="$label" :value="$value" :hint="$hint" :tone="$tone" :href="$href" />
            @endforeach
        </div>
    @endif

    <div class="grid gap-6 xl:grid-cols-3">
        @if ($on('trend'))
            <section class="card p-5 xl:col-span-2">
                <h2 class="font-semibold text-ink-900">Parcel volume</h2>
                <p class="text-xs text-slate-500">Created vs delivered, last 30 days</p>
                <div class="mt-4 h-64"><canvas data-chart="{{ json_encode($trend) }}"></canvas></div>
            </section>
        @endif
        @if ($on('status'))
            <section class="card p-5">
                <h2 class="font-semibold text-ink-900">Status breakdown</h2>
                <p class="text-xs text-slate-500">All parcels</p>
                <div class="mt-4 h-64"><canvas data-chart="{{ json_encode($status) }}"></canvas></div>
            </section>
        @endif

        @if ($on('revenue'))
            <section class="card p-5 xl:col-span-2">
                <h2 class="font-semibold text-ink-900">Revenue</h2>
                <p class="text-xs text-slate-500">Delivery charges earned vs rider commission paid out, by delivery date</p>
                <div class="mt-4 h-64"><canvas data-chart="{{ json_encode($revenue) }}"></canvas></div>
            </section>
        @endif
        @if ($on('merchants'))
            <section class="card p-5">
                <h2 class="font-semibold text-ink-900">Top merchants this month</h2>
                <ul class="mt-4 divide-y divide-slate-100 text-sm">
                    @forelse ($merchants as $row)
                        <li class="flex items-center justify-between py-2.5">
                            <a href="{{ route('admin.merchants.show', $row->merchant_id) }}" class="link">{{ $row->merchant->business_name }}</a>
                            <span class="text-slate-500">{{ $row->parcels }} parcels · {{ money($row->cod) }}</span>
                        </li>
                    @empty
                        <li class="py-4 text-slate-500">No parcels this month yet.</li>
                    @endforelse
                </ul>
            </section>
        @endif

        @if ($on('earnings'))
            <section class="card p-5 xl:col-span-3">
                <h2 class="font-semibold text-ink-900">Commission earned</h2>
                <p class="text-xs text-slate-500">Last 30 days</p>
                <div class="mt-4 h-56"><canvas data-chart="{{ json_encode($earnings) }}"></canvas></div>
            </section>
        @endif

        @if ($on('queue'))
            <section class="card overflow-hidden xl:col-span-3">
                <div class="flex items-center justify-between border-b border-slate-200 px-5 py-3">
                    <h2 class="font-semibold text-ink-900">My delivery queue</h2>
                    <a href="{{ route('parcels.index', ['status' => 'active']) }}" class="link text-sm">View all</a>
                </div>
                <ul class="divide-y divide-slate-100">
                    @forelse ($queue as $p)
                        <li class="flex flex-wrap items-center justify-between gap-3 px-5 py-3">
                            <div>
                                <a href="{{ route('parcels.show', $p) }}" class="font-semibold text-ink-900 hover:underline">{{ $p->recipient_name }}</a>
                                <p class="text-sm text-slate-600">{{ $p->recipient_address }}, {{ $p->recipient_city }}</p>
                                <p class="text-xs text-slate-500"><a href="tel:{{ $p->recipient_phone }}" class="link">{{ $p->recipient_phone }}</a> · {{ $p->tracking_code }} · Collect <b>{{ money($p->cod_amount) }}</b></p>
                            </div>
                            <div class="flex items-center gap-2"><x-status-badge :status="$p->status" /><a href="{{ route('parcels.show', $p) }}" class="btn-dark btn-sm">Update</a></div>
                        </li>
                    @empty
                        <li><x-empty message="No active deliveries assigned to you." /></li>
                    @endforelse
                </ul>
            </section>
        @endif

        @if ($on('branches'))
            <section class="card overflow-hidden xl:col-span-3">
                <h2 class="border-b border-slate-200 px-5 py-3 font-semibold text-ink-900">Branch performance</h2>
                <div class="overflow-x-auto"><table class="table">
                    <thead class="bg-slate-50"><tr><th>Branch</th><th class="text-right">Total</th><th class="text-right">Active</th><th class="text-right">Delivered</th><th class="text-right">Returned</th><th class="text-right">Success</th><th class="text-right">Revenue</th></tr></thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($branches as $b)
                            <tr>
                                <td><a href="{{ route('parcels.index', ['branch_id' => $b->id]) }}" class="link">{{ $b->name }}</a> <span class="text-xs text-slate-400">{{ $b->code }}</span></td>
                                <td class="text-right">{{ $b->total }}</td><td class="text-right">{{ $b->active }}</td><td class="text-right">{{ $b->delivered }}</td><td class="text-right">{{ $b->returned }}</td>
                                <td class="text-right">{{ ($b->delivered + $b->returned) ? round($b->delivered / ($b->delivered + $b->returned) * 100).'%' : '—' }}</td>
                                <td class="text-right font-medium tabular-nums">{{ money($b->revenue) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table></div>
            </section>
        @endif

        @if ($on('riders'))
            <section class="card overflow-hidden {{ $on('unassigned') ? 'xl:col-span-1' : 'xl:col-span-3' }}">
                <div class="flex items-center justify-between border-b border-slate-200 px-5 py-3">
                    <h2 class="font-semibold text-ink-900">Rider workload</h2>
                </div>
                <ul class="divide-y divide-slate-100 text-sm">
                    @forelse ($riders as $r)
                        <li class="flex items-center justify-between px-5 py-3">
                            <a href="{{ route('parcels.index', ['rider_id' => $r->id, 'status' => 'active']) }}" class="link">{{ $r->name }}</a>
                            <span class="text-xs text-slate-500">{{ $r->active }} active · {{ $r->out }} out · {{ $r->delivered_today }} today</span>
                        </li>
                    @empty
                        <li class="px-5 py-4 text-slate-500">No riders in this branch.</li>
                    @endforelse
                </ul>
            </section>
        @endif

        @if ($on('unassigned'))
            <section class="card overflow-hidden {{ $on('riders') ? 'xl:col-span-2' : 'xl:col-span-3' }}">
                <div class="flex items-center justify-between border-b border-slate-200 px-5 py-3">
                    <h2 class="font-semibold text-ink-900">Needs a rider</h2>
                    <a href="{{ route('parcels.index', ['rider_id' => 'none']) }}" class="link text-sm">Assign in bulk</a>
                </div>
                <ul class="divide-y divide-slate-100 text-sm">
                    @forelse ($unassigned as $p)
                        <li class="flex items-center justify-between px-5 py-3">
                            <span><a href="{{ route('parcels.show', $p) }}" class="link font-mono text-xs">{{ $p->tracking_code }}</a> · {{ $p->merchant->business_name }} → {{ $p->recipient_city }}</span>
                            <x-status-badge :status="$p->status" />
                        </li>
                    @empty
                        <li class="px-5 py-4 text-slate-500">Every open parcel has a rider.</li>
                    @endforelse
                </ul>
            </section>
        @endif

        @if ($on('finance'))
            <section class="card p-5">
                <h2 class="font-semibold text-ink-900">Payouts</h2>
                <dl class="mt-4 space-y-3 text-sm">
                    <div class="flex justify-between"><dt class="text-slate-500">Unpaid balance</dt><dd class="text-lg font-bold text-ink-900">{{ money($finance['unpaid']) }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Payout in progress</dt><dd class="font-semibold">{{ money($finance['pending']) }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Last paid</dt><dd>{{ $finance['last'] ? money($finance['last']->amount).' on '.$finance['last']->paid_at->format('M j') : '—' }}</dd></div>
                </dl>
                <a href="{{ route('payouts.index') }}" class="btn-secondary mt-4 w-full">View payouts</a>
            </section>
        @endif

        @if ($on('recent'))
            <section class="card overflow-hidden {{ $on('finance') ? 'xl:col-span-2' : 'xl:col-span-3' }}">
                <div class="flex items-center justify-between border-b border-slate-200 px-5 py-3">
                    <h2 class="font-semibold text-ink-900">Recent activity</h2>
                    <a href="{{ route('parcels.index') }}" class="link text-sm">All parcels</a>
                </div>
                <div class="overflow-x-auto"><table class="table">
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($recent as $p)
                            <tr>
                                <td><a href="{{ route('parcels.show', $p) }}" class="link font-mono text-xs">{{ $p->tracking_code }}</a></td>
                                <td>{{ $p->recipient_name }}<p class="text-xs text-slate-500">{{ $p->recipient_city }}</p></td>
                                @unless ($user->role->isMerchant())<td class="text-slate-600">{{ $p->merchant->business_name }}</td>@endunless
                                <td><x-status-badge :status="$p->status" /></td>
                                <td class="text-right text-xs text-slate-500">{{ $p->updated_at->diffForHumans() }}</td>
                            </tr>
                        @empty
                            <tr><td><x-empty message="No parcels yet." /></td></tr>
                        @endforelse
                    </tbody>
                </table></div>
            </section>
        @endif
    </div>
</x-layouts.app>
