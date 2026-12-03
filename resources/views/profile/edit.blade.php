<x-layouts.app title="Profile">
    <x-page-header title="Your profile" :subtitle="$user->role->label().($user->branch ? ' · '.$user->branch->name : '').($user->merchant ? ' · '.$user->merchant->business_name : '')" />
    <div class="grid gap-6 lg:grid-cols-3">
        <form method="POST" action="{{ route('profile.update') }}" class="card space-y-6 p-6 lg:col-span-2">
            @csrf @method('PUT')
            <div>
                <h2 class="font-semibold text-ink-900">Account</h2>
                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <x-form.input name="name" label="Name" :value="$user->name" required />
                    <x-form.input name="email" type="email" label="Email" :value="$user->email" required />
                    <x-form.input name="phone" label="Phone" :value="$user->phone" />
                </div>
            </div>
            @if ($user->role === \App\Enums\Role::Merchant)
                @php($m = $user->merchant)
                <div class="border-t border-slate-100 pt-6">
                    <h2 class="font-semibold text-ink-900">Business &amp; payouts</h2>
                    <div class="mt-4 grid gap-4 sm:grid-cols-2">
                        <x-form.input name="business_name" label="Business name" :value="$m->business_name" required />
                        <x-form.input name="business_email" type="email" label="Business email" :value="$m->email" hint="Receives delivery and return alerts" />
                        <x-form.input name="business_phone" label="Business phone" :value="$m->phone" />
                        <x-form.input name="address" label="Default pickup address" :value="$m->address" />
                        <x-form.select name="payout_method" label="Payout method" :options="\App\Models\Payout::METHODS" :value="$m->payout_method" />
                        <x-form.input name="payout_details" label="Payout account details" :value="$m->payout_details" hint="Bank name and account, or wallet number" />
                        <x-form.checkbox name="notify_email" label="Email me when parcels are delivered, fail or are returned" :checked="$m->notify_email" class="sm:col-span-2" />
                    </div>
                    <p class="mt-3 text-xs text-slate-500">Delivery rate: {{ $m->delivery_charge ? money($m->delivery_charge).' base (custom rate)' : 'standard rate' }}. Contact us to change it.</p>
                </div>
            @endif
            <button class="btn-primary">Save profile</button>
        </form>
        <form method="POST" action="{{ route('profile.password') }}" class="card h-fit space-y-4 p-6">
            @csrf @method('PUT')
            <h2 class="font-semibold text-ink-900">Change password</h2>
            <x-form.input name="current_password" type="password" label="Current password" required autocomplete="current-password" />
            <x-form.input name="password" type="password" label="New password" required autocomplete="new-password" />
            <x-form.input name="password_confirmation" type="password" label="Confirm new password" required autocomplete="new-password" />
            <button class="btn-dark w-full">Update password</button>
        </form>
    </div>
</x-layouts.app>
