@php($user = auth()->user())
@php($staffView = ! $user->role->isMerchant())
<x-layouts.app :title="$parcel->tracking_code">
    <x-page-header :title="$parcel->tracking_code" :subtitle="'Created '.$parcel->created_at->format('M j, Y g:i A').($parcel->creator ? ' by '.$parcel->creator->name : '')">
        <x-slot:actions>
            <x-status-badge :status="$parcel->status" class="px-3 py-1 text-sm" />
            <a href="{{ route('track.show', $parcel->tracking_code) }}" target="_blank" class="btn-secondary">Public page</a>
            <a href="{{ route('parcels.label', $parcel) }}" target="_blank" class="btn-secondary">Print label</a>
            @can('update', $parcel)<a href="{{ route('parcels.edit', $parcel) }}" class="btn-secondary">Edit</a>@endcan
        </x-slot:actions>
    </x-page-header>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            {{-- Actions --}}
            @php($canOverride = $user->can('overrideStatus', $parcel))
            @php($canOther = $user->can('addUpdate', $parcel) && $user->role !== \App\Enums\Role::Rider)
            @if ($nextStatuses || $customStatuses->isNotEmpty() || $canOverride || $riders->isNotEmpty())
                <section class="card p-6">
                    <h2 class="font-semibold text-ink-900">Update parcel</h2>
                    <div class="mt-4 grid gap-6 {{ $riders->isNotEmpty() ? 'md:grid-cols-2' : '' }}">
                        @if ($nextStatuses || $customStatuses->isNotEmpty() || $canOverride)
                            <form method="POST" action="{{ route('parcels.status', $parcel) }}" class="space-y-3" data-event-form>
                                @csrf
                                <div>
                                    <label for="event" class="label">Record event</label>
                                    <select id="event" name="event" class="input" required data-event-select>
                                        <option value="">Choose an event…</option>
                                        @if ($nextStatuses)
                                            <optgroup label="Move parcel to">
                                                @foreach ($nextStatuses as $s)<option value="status:{{ $s->value }}" @selected(old('event') === 'status:'.$s->value)>{{ $s->label() }}</option>@endforeach
                                            </optgroup>
                                        @endif
                                        @if ($customStatuses->isNotEmpty() || $canOther)
                                            <optgroup label="Add tracking update (status stays {{ $parcel->status->label() }})">
                                                @foreach ($customStatuses as $c)<option value="update:{{ $c->id }}" @selected(old('event') === 'update:'.$c->id)>{{ $c->name }}{{ $c->is_public ? '' : ' (internal)' }}</option>@endforeach
                                                @if ($canOther)<option value="other" @selected(old('event') === 'other')>Other… type your own update</option>@endif
                                            </optgroup>
                                        @endif
                                        @if ($canOverride)
                                            <optgroup label="Correct status (admin)">
                                                @foreach (\App\Enums\ParcelStatus::cases() as $s)
                                                    @continue($s === $parcel->status || in_array($s, $nextStatuses, true))
                                                    <option value="override:{{ $s->value }}" @selected(old('event') === 'override:'.$s->value)>Set to {{ $s->label() }}</option>
                                                @endforeach
                                            </optgroup>
                                        @endif
                                    </select>
                                    @error('event')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                                </div>
                                @if ($canOther)
                                    <div data-other-fields class="{{ old('event') === 'other' ? '' : 'hidden' }} space-y-3 rounded-lg bg-slate-50 p-3 ring-1 ring-slate-200">
                                        <x-form.input name="custom_title" label="Update" placeholder="e.g. Awaiting import permit" />
                                        <div class="flex flex-wrap gap-4">
                                            <x-form.checkbox name="is_public" label="Show on tracking page" :checked="true" />
                                            <x-form.checkbox name="notify" label="Notify customer" :checked="false" />
                                        </div>
                                    </div>
                                @endif
                                <p data-override-warning class="{{ str_starts_with((string) old('event'), 'override:') ? '' : 'hidden' }} rounded-lg bg-amber-50 p-3 text-xs text-amber-800 ring-1 ring-amber-200">Corrections skip the normal flow. The change is logged with your name, and the customer is notified if that status has alerts turned on.</p>
                                <x-form.input name="location" label="Location" :value="$user->branch?->name" placeholder="e.g. Central Hub" />
                                <x-form.input name="note" label="Note" placeholder="Optional, shown on tracking page" />
                                <button class="btn-primary w-full">Save event</button>
                            </form>
                        @endif
                        @if ($riders->isNotEmpty())
                            <form method="POST" action="{{ route('parcels.assign', $parcel) }}" class="space-y-3">
                                @csrf
                                <x-form.select name="rider_id" label="{{ $parcel->rider ? 'Reassign rider' : 'Assign rider' }}" :value="$parcel->rider_id"
                                    :options="$riders->mapWithKeys(fn ($r) => [$r->id => $r->name.' · '.($r->branch?->code ?? '—')])" placeholder="Choose rider…" />
                                <button class="btn-dark w-full">Assign</button>
                                @if ($parcel->rider)
                                    <p class="text-xs text-slate-500">Current: {{ $parcel->rider->name }} · {{ $parcel->rider->phone }}</p>
                                @endif
                            </form>
                        @endif
                    </div>
                </section>
            @endif

            {{-- Timeline --}}
            <section class="card p-6">
                <h2 class="font-semibold text-ink-900">Tracking history</h2>
                <ol class="mt-5 space-y-6 border-l-2 border-slate-100 pl-6">
                    @foreach ($parcel->events as $event)
                        @continue(! $staffView && ! $event->is_public)
                        <li class="relative">
                            <span class="absolute -left-[31px] top-1 h-3.5 w-3.5 rounded-full {{ $loop->first ? 'bg-brand-600 ring-4 ring-brand-100' : ($event->is_public ? 'bg-slate-300' : 'bg-white ring-2 ring-slate-300') }}"></span>
                            <div class="flex flex-wrap items-center gap-2">
                                <p class="text-sm font-semibold text-ink-900">{{ $event->title }}</p>
                                @unless ($event->is_public)<span class="rounded bg-slate-100 px-1.5 text-[10px] font-semibold uppercase text-slate-500">internal</span>@endunless
                            </div>
                            <p class="text-xs text-slate-500">
                                {{ $event->created_at->format('D, M j · g:i A') }}
                                @if ($event->location) · {{ $event->location }}@endif
                                @if ($staffView && $event->user) · by {{ $event->user->name }}@endif
                            </p>
                            @if ($event->note)<p class="mt-1 text-sm text-slate-600">{{ $event->note }}</p>@endif
                        </li>
                    @endforeach
                </ol>
            </section>
        </div>

        <div class="space-y-6">
            <section class="card p-6 text-sm">
                <h2 class="font-semibold text-ink-900">Recipient</h2>
                <p class="mt-3 font-medium">{{ $parcel->recipient_name }}</p>
                <p class="text-slate-600"><a href="tel:{{ $parcel->recipient_phone }}" class="link">{{ $parcel->recipient_phone }}</a></p>
                @if ($parcel->recipient_email)<p class="text-slate-600">{{ $parcel->recipient_email }}</p>@endif
                <p class="mt-2 text-slate-600">{{ $parcel->recipient_address }}@if ($parcel->recipient_city), {{ $parcel->recipient_city }}@endif</p>
            </section>
            <section class="card p-6 text-sm">
                <h2 class="font-semibold text-ink-900">Shipment</h2>
                <dl class="mt-3 grid grid-cols-2 gap-y-2">
                    <dt class="text-slate-500">Merchant</dt><dd class="text-right">{{ $parcel->merchant->business_name }}</dd>
                    @if ($parcel->merchant_reference)<dt class="text-slate-500">Order ref</dt><dd class="text-right">{{ $parcel->merchant_reference }}</dd>@endif
                    <dt class="text-slate-500">Branch</dt><dd class="text-right">{{ $parcel->branch?->name ?? '—' }}</dd>
                    <dt class="text-slate-500">Rider</dt><dd class="text-right">{{ $parcel->rider?->name ?? 'Unassigned' }}</dd>
                    <dt class="text-slate-500">Category</dt><dd class="text-right">{{ \App\Models\Parcel::CATEGORIES[$parcel->category] ?? $parcel->category }}</dd>
                    <dt class="text-slate-500">Weight</dt><dd class="text-right">{{ $parcel->weight }} kg</dd>
                    <dt class="text-slate-500">Pickup</dt><dd class="text-right">{{ $parcel->pickup_address ?? '—' }}</dd>
                </dl>
                @if ($parcel->description)<p class="mt-3 rounded-lg bg-slate-50 p-3 text-slate-600">{{ $parcel->description }}</p>@endif
            </section>
            <section class="card p-6 text-sm">
                <h2 class="font-semibold text-ink-900">Payment</h2>
                <dl class="mt-3 grid grid-cols-2 gap-y-2">
                    <dt class="text-slate-500">Cash on delivery</dt><dd class="text-right tabular-nums">{{ money($parcel->cod_amount) }}</dd>
                    <dt class="text-slate-500">Delivery charge</dt><dd class="text-right tabular-nums">− {{ money($parcel->delivery_charge) }}</dd>
                    <dt class="border-t border-slate-100 pt-2 font-semibold">Merchant receives</dt><dd class="border-t border-slate-100 pt-2 text-right font-semibold tabular-nums">{{ money($parcel->merchantNet()) }}</dd>
                    @if ($user->role !== \App\Enums\Role::Merchant && $user->role !== \App\Enums\Role::MerchantStaff && $parcel->rider_commission !== null)
                        <dt class="text-slate-500">Rider commission</dt><dd class="text-right tabular-nums">{{ money($parcel->rider_commission) }}</dd>
                    @endif
                </dl>
                <div class="mt-3 space-y-1 text-xs">
                    @if ($parcel->merchantPayout && ($user->isAdmin() || $user->role === \App\Enums\Role::Merchant))
                        <p>Merchant payout: <a href="{{ route('payouts.show', $parcel->merchantPayout) }}" class="link">{{ $parcel->merchantPayout->reference }}</a> ({{ $parcel->merchantPayout->status }})</p>
                    @elseif ($parcel->status === \App\Enums\ParcelStatus::Delivered)
                        <p class="text-amber-700">Awaiting merchant payout</p>
                    @endif
                    @if ($parcel->riderPayout && ($user->role->isOperations() || $user->role === \App\Enums\Role::Rider))
                        <p>Rider payout: <a href="{{ route('payouts.show', $parcel->riderPayout) }}" class="link">{{ $parcel->riderPayout->reference }}</a> ({{ $parcel->riderPayout->status }})</p>
                    @endif
                </div>
            </section>
            @if ($user->can('cancel', $parcel) || $user->can('delete', $parcel))
                <section class="card space-y-3 p-6">
                    @can('cancel', $parcel)
                        <form method="POST" action="{{ route('parcels.cancel', $parcel) }}" data-confirm="Cancel this parcel? This cannot be undone.">
                            @csrf
                            <button class="btn-secondary w-full text-rose-700">Cancel parcel</button>
                        </form>
                    @endcan
                    @can('delete', $parcel)
                        <form method="POST" action="{{ route('parcels.destroy', $parcel) }}" data-confirm="Permanently delete this parcel and its history?">
                            @csrf @method('DELETE')
                            <button class="btn-danger w-full">Delete parcel</button>
                        </form>
                    @endcan
                </section>
            @endif
        </div>
    </div>
</x-layouts.app>
