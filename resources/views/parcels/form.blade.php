@php($user = auth()->user())
@php($editing = $parcel->exists)
<x-layouts.app :title="$editing ? 'Edit parcel' : 'New parcel'">
    <x-page-header :title="$editing ? 'Edit '.$parcel->tracking_code : 'Create a parcel'" subtitle="Delivery charge is calculated from weight unless set manually." />

    <form method="POST" action="{{ $editing ? route('parcels.update', $parcel) : route('parcels.store') }}" class="grid gap-6 lg:grid-cols-3">
        @csrf
        @if ($editing) @method('PUT') @endif
        <div class="space-y-6 lg:col-span-2">
            <section class="card p-6">
                <h2 class="font-semibold text-ink-900">Recipient</h2>
                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <x-form.input name="recipient_name" label="Full name" :value="$parcel->recipient_name" required />
                    <x-form.input name="recipient_phone" label="Phone" :value="$parcel->recipient_phone" required hint="Used for SMS updates" />
                    <x-form.input name="recipient_email" type="email" label="Email (optional)" :value="$parcel->recipient_email" hint="Used for email updates" />
                    <x-form.input name="recipient_city" label="City / area" :value="$parcel->recipient_city" />
                    <x-form.input name="recipient_address" label="Delivery address" :value="$parcel->recipient_address" required class="sm:col-span-2" />
                </div>
            </section>
            <section class="card p-6">
                <h2 class="font-semibold text-ink-900">Package</h2>
                <div class="mt-4 grid gap-4 sm:grid-cols-3">
                    <x-form.select name="category" label="Category" :options="\App\Models\Parcel::CATEGORIES" :value="$parcel->category" />
                    <x-form.input name="weight" type="number" step="0.1" min="0.1" label="Weight (kg)" :value="$parcel->weight" required />
                    <x-form.input name="merchant_reference" label="Order reference" :value="$parcel->merchant_reference" />
                    <x-form.textarea name="description" label="Contents / instructions" :value="$parcel->description" rows="2" class="sm:col-span-3" />
                </div>
            </section>
        </div>
        <div class="space-y-6">
            <section class="card space-y-4 p-6">
                <h2 class="font-semibold text-ink-900">Merchant &amp; payment</h2>
                @if ($merchants->isNotEmpty() && ! $editing)
                    <x-form.select name="merchant_id" label="Merchant" :options="$merchants" :value="request('merchant_id')" placeholder="Select merchant…" required />
                @else
                    <div><p class="label">Merchant</p><p class="text-sm">{{ $parcel->merchant?->business_name ?? $user->merchant?->business_name }}</p></div>
                @endif
                @if ($branches->isNotEmpty())
                    <x-form.select name="branch_id" label="Handling branch" :options="$branches" :value="$parcel->branch_id" placeholder="Merchant's default branch" />
                @endif
                <x-form.input name="pickup_address" label="Pickup address" :value="$parcel->pickup_address" placeholder="Defaults to merchant address" />
                <x-form.input name="cod_amount" type="number" step="0.01" min="0" label="Cash to collect (COD)" :value="$parcel->cod_amount ?? 0" hint="0 if prepaid" />
                @if ($user->role->isOperations())
                    <x-form.input name="delivery_charge" type="number" step="0.01" min="0" label="Delivery charge override" :value="$editing ? $parcel->delivery_charge : null" placeholder="Auto from weight" />
                @endif
            </section>
            <div class="flex gap-2">
                <button class="btn-primary flex-1">{{ $editing ? 'Save changes' : 'Create parcel' }}</button>
                <a href="{{ $editing ? route('parcels.show', $parcel) : route('parcels.index') }}" class="btn-secondary">Cancel</a>
            </div>
        </div>
    </form>
</x-layouts.app>
