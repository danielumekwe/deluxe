<x-layouts.app :title="$merchant->exists ? 'Edit merchant' : 'New merchant'">
    <x-page-header :title="$merchant->exists ? 'Edit '.$merchant->business_name : 'New merchant'" />
    <form method="POST" action="{{ $merchant->exists ? route('admin.merchants.update', $merchant) : route('admin.merchants.store') }}" class="card max-w-3xl space-y-6 p-6">
        @csrf @if ($merchant->exists) @method('PUT') @endif
        <div class="grid gap-4 sm:grid-cols-2">
            <x-form.input name="business_name" label="Business name" :value="$merchant->business_name" required />
            <x-form.input name="contact_name" label="Contact person" :value="$merchant->contact_name" required />
            <x-form.input name="email" type="email" label="Business email" :value="$merchant->email" hint="Receives delivery alerts" />
            <x-form.input name="phone" label="Phone" :value="$merchant->phone" />
            <x-form.input name="address" label="Pickup address" :value="$merchant->address" class="sm:col-span-2" />
            <x-form.select name="branch_id" label="Home branch" :options="$branches" :value="$merchant->branch_id" placeholder="— Select —" />
            <x-form.input name="delivery_charge" type="number" step="0.01" min="0" label="Custom base rate" :value="$merchant->delivery_charge" placeholder="Standard rate" />
            <x-form.select name="payout_method" label="Payout method" :options="\App\Models\Payout::METHODS" :value="$merchant->payout_method" />
            <x-form.input name="payout_details" label="Payout account details" :value="$merchant->payout_details" />
        </div>
        @unless ($merchant->exists)
            <fieldset class="rounded-lg bg-slate-50 p-4">
                <legend class="px-1 text-sm font-semibold text-ink-900">Merchant login</legend>
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-form.input name="login_email" type="email" label="Login email" required />
                    <x-form.input name="login_password" type="password" label="Temporary password" required autocomplete="new-password" />
                </div>
            </fieldset>
        @endunless
        <div class="flex flex-wrap gap-6">
            <x-form.checkbox name="notify_email" label="Email delivery alerts" :checked="$merchant->notify_email" />
            <x-form.checkbox name="is_active" label="Merchant is active" :checked="$merchant->is_active" />
        </div>
        <div class="flex gap-2"><button class="btn-primary">Save</button><a href="{{ $merchant->exists ? route('admin.merchants.show', $merchant) : route('admin.merchants.index') }}" class="btn-secondary">Cancel</a></div>
    </form>
</x-layouts.app>
