<x-layouts.app title="Tracking statuses">
    <x-page-header title="Tracking statuses" subtitle="Extra updates staff can record on a parcel, such as customs or airport events. They appear on the timeline without changing where the parcel is in the delivery flow." />

    <div class="grid gap-6 xl:grid-cols-3">
        <div class="space-y-4 xl:col-span-2">
            <div class="card overflow-hidden">
                <div class="overflow-x-auto"><table class="table">
                    <thead class="bg-slate-50"><tr><th colspan="7" class="p-0">
                        <div class="grid grid-cols-[1fr_auto_auto_auto_auto_auto_auto] gap-4 px-4 py-3 text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <span>Status</span><span class="w-16 text-center">Public</span><span class="w-16 text-center">Notify</span><span class="w-16 text-center">Riders</span><span class="w-12 text-right">Used</span><span class="w-16 text-center">Active</span><span class="w-[92px]"></span>
                        </div>
                    </th></tr></thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($statuses as $st)
                            <tr>
                                <td colspan="7" class="p-0">
                                    <form method="POST" action="{{ route('admin.tracking-statuses.update', $st) }}" class="grid grid-cols-[1fr_auto_auto_auto_auto_auto_auto] items-center gap-4 px-4 py-3">
                                        @csrf @method('PUT')
                                        <div>
                                            <input name="name" value="{{ $st->name }}" class="input py-1.5" aria-label="Name" required>
                                            <input name="description" value="{{ $st->description }}" class="mt-1 block w-full border-0 bg-transparent p-0 text-xs text-slate-500 focus:ring-0" placeholder="Add a description for staff (optional)" aria-label="Description">
                                        </div>
                                        @foreach (['is_public' => 'Shown on tracking page', 'notify_customer' => 'Send SMS/email', 'rider_can_use' => 'Riders can record', 'is_active' => 'Active'] as $field => $label)
                                            <label class="flex w-16 justify-center" title="{{ $label }}"><input type="hidden" name="{{ $field }}" value="0"><input type="checkbox" name="{{ $field }}" value="1" @checked($st->$field) class="h-4 w-4 rounded border-slate-300 text-brand-600" aria-label="{{ $label }}"></label>
                                            @if ($field === 'rider_can_use')<span class="w-12 text-right text-xs text-slate-500">{{ $usage[$st->name] ?? 0 }}×</span>@endif
                                        @endforeach
                                        <div class="flex w-[92px] gap-1">
                                            <button class="btn-secondary btn-sm">Save</button>
                                            <button form="del-{{ $st->id }}" class="btn-secondary btn-sm text-rose-700" aria-label="Remove {{ $st->name }}">✕</button>
                                        </div>
                                    </form>
                                    <form id="del-{{ $st->id }}" method="POST" action="{{ route('admin.tracking-statuses.destroy', $st) }}" data-confirm="Remove “{{ $st->name }}”? Updates already recorded on parcels stay.">@csrf @method('DELETE')</form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7"><x-empty message="No custom tracking statuses yet." /></td></tr>
                        @endforelse
                    </tbody>
                </table></div>
            </div>
            <div class="card p-5 text-sm text-slate-600">
                <p class="font-semibold text-ink-900">Core delivery statuses</p>
                <p class="mt-1">These drive the delivery flow, commissions and payouts, so they can't be renamed. Admins can still correct a parcel to any of them from the parcel page.</p>
                <div class="mt-3 flex flex-wrap gap-2">@foreach ($core as $c)<x-status-badge :status="$c" />@endforeach</div>
            </div>
        </div>

        <form method="POST" action="{{ route('admin.tracking-statuses.store') }}" class="card h-fit space-y-4 p-6">
            @csrf
            <h2 class="font-semibold text-ink-900">Add a tracking status</h2>
            <x-form.input name="name" label="Name" placeholder="e.g. Awaiting import permit" required />
            <x-form.input name="description" label="Description (optional)" placeholder="When staff should use it" />
            <div class="space-y-2">
                <x-form.checkbox name="is_public" label="Show on the public tracking page" :checked="true" />
                <x-form.checkbox name="notify_customer" label="Send the customer an SMS/email" :checked="false" />
                <x-form.checkbox name="rider_can_use" label="Riders can record it" :checked="false" />
                <input type="hidden" name="is_active" value="1">
            </div>
            <button class="btn-primary w-full">Add status</button>
        </form>
    </div>
</x-layouts.app>
