@php($s = fn ($k) => \App\Models\Setting::get($k))
<x-layouts.app title="Settings">
    <x-page-header title="Settings" />
    <div class="grid gap-6 lg:grid-cols-3">
    <form method="POST" action="{{ route('admin.settings.update') }}" class="card space-y-6 p-6 lg:col-span-2">
        @csrf @method('PUT')
        <div><h2 class="font-semibold text-ink-900">Company</h2><div class="mt-4 grid gap-4 sm:grid-cols-2">
            <x-form.input name="company_name" label="Name" :value="$s('company_name')" required />
            <x-form.input name="company_email" label="Email" :value="$s('company_email')" required />
            <x-form.input name="company_phone" label="Phone" :value="$s('company_phone')" />
            <x-form.input name="currency_symbol" label="Currency symbol" :value="$s('currency_symbol')" required />
            <x-form.input name="company_address" label="Address" :value="$s('company_address')" class="sm:col-span-2" />
        </div></div>
        <div class="border-t border-slate-100 pt-6"><h2 class="font-semibold text-ink-900">Delivery pricing &amp; rider commission</h2><div class="mt-4 grid gap-4 sm:grid-cols-3">
            <x-form.input name="delivery_base_charge" type="number" step="0.01" label="Base charge" :value="$s('delivery_base_charge')" required />
            <x-form.input name="delivery_included_kg" type="number" step="0.1" label="Included kg" :value="$s('delivery_included_kg')" required />
            <x-form.input name="delivery_per_kg" type="number" step="0.01" label="Per extra kg" :value="$s('delivery_per_kg')" required />
            <x-form.select name="rider_commission_type" label="Default commission" :options="['flat' => 'Flat per delivery', 'percent' => '% of delivery charge']" :value="$s('rider_commission_type')" />
            <x-form.input name="rider_commission_value" type="number" step="0.01" label="Commission value" :value="$s('rider_commission_value')" required />
        </div></div>
        <div class="border-t border-slate-100 pt-6"><h2 class="font-semibold text-ink-900">Customer notifications</h2>
            <div class="mt-4 flex gap-6"><x-form.checkbox name="notify_sms" label="SMS" :checked="(bool) $s('notify_sms')" /><x-form.checkbox name="notify_email" label="Email" :checked="(bool) $s('notify_email')" /></div>
            <p class="label mt-4">Notify on these events</p>
            <div class="grid gap-2 sm:grid-cols-3">@foreach (\App\Enums\ParcelStatus::cases() as $st)<label class="flex items-center gap-2 text-sm"><input type="checkbox" name="notify_statuses[]" value="{{ $st->value }}" @checked(in_array($st->value, $notifyStatuses)) class="rounded border-slate-300 text-brand-600"> {{ $st->label() }}</label>@endforeach</div>
            <x-form.textarea name="sms_template" label="SMS template" :value="$s('sms_template')" rows="2" class="mt-4" />
            <p class="mt-1 text-xs text-slate-500">Placeholders: {company} {code} {status} {name} {url}</p>
        </div>
        <button class="btn-primary">Save settings</button>
    </form>
    <form method="POST" action="{{ route('admin.settings.test-sms') }}" class="card h-fit space-y-3 p-6">
        @csrf
        <h2 class="font-semibold text-ink-900">Test SMS gateway</h2>
        <p class="text-xs text-slate-500">The default gateway writes messages to the app log. Bind a real provider to <code>SmsGateway</code> in AppServiceProvider.</p>
        <x-form.input name="phone" label="Phone number" required />
        <button class="btn-dark w-full">Send test</button>
    </form>
    </div>
</x-layouts.app>
