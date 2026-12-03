@php($s = fn ($k) => \App\Models\Setting::get($k))
@php($current = old('sms_provider', $s('sms_provider')))
<x-layouts.app title="SMS Gateway">
    <x-page-header title="SMS gateway settings" subtitle="Send parcel SMS through your own provider account. Credentials are stored encrypted and never shown again." />
    @include('partials.feature-locked', ['feature' => 'sms', 'name' => 'SMS sending'])

    <div class="grid gap-6 xl:grid-cols-3">
        <form method="POST" action="{{ route('admin.comm.sms.update') }}" class="card space-y-6 p-6 xl:col-span-2">
            @csrf @method('PUT')
            <x-admin.toggle name="sms_enabled" label="Send SMS notifications" description="When off, no SMS is sent. Settings are kept." :checked="\App\Models\Setting::bool('sms_enabled')" />

            <div class="grid gap-4 border-t border-slate-100 pt-6 sm:grid-cols-3">
                <x-form.select name="sms_provider" label="Provider" :options="collect($providers)->map(fn ($p) => $p['label'])->all()" :value="$current" data-sms-provider />
                <x-form.input name="sms_default_country_code" label="Default country code" :value="$s('sms_default_country_code')" hint="Used for local numbers like 0803…; 234 = Nigeria." />
                <x-form.input name="sms_timeout" type="number" label="Request timeout (seconds)" :value="$s('sms_timeout')" min="5" max="60" />
            </div>

            @foreach ($providers as $key => $provider)
                <fieldset data-sms-fields="{{ $key }}" @class(['space-y-4 border-t border-slate-100 pt-6', 'hidden' => $key !== $current]) @disabled($key !== $current)>
                    <legend class="sr-only">{{ $provider['label'] }}</legend>
                    <h2 class="font-semibold text-ink-900">{{ $provider['label'] }}</h2>
                    <p class="rounded-lg bg-sky-50 p-3 text-xs text-sky-900 ring-1 ring-sky-200">{{ $provider['help'] }}</p>
                    <div class="grid gap-4 sm:grid-cols-2">
                        @foreach ($provider['fields'] as [$field, $label, $type, $required, $hint])
                            @php($name = "sms_{$key}_{$field}")
                            @php($label = $label.($required ? ' *' : ''))
                            @if ($type === 'secret')
                                <x-admin.secret :name="$name" :label="$label" :key="$name" :hint="$hint ?? 'Stored encrypted.'" />
                            @elseif ($type === 'textarea')
                                <div class="sm:col-span-2">
                                    <x-form.textarea :name="$name" :label="$label" :value="$s($name) ?: ($field === 'body' ? \App\Services\Communication\Sms\Providers\CustomHttpProvider::DEFAULT_BODY : '')" rows="3" class="font-mono text-xs" />
                                    @if ($hint)<p class="mt-1 text-xs text-slate-500">{{ $hint }}</p>@endif
                                </div>
                            @elseif (str_starts_with($type, 'select:'))
                                <x-form.select :name="$name" :label="$label" :options="\App\Http\Controllers\Admin\Communication\SmsSettingsController::options($type)" :value="$s($name)" :hint="$hint" />
                            @else
                                <x-form.input :name="$name" :type="$type === 'url' ? 'url' : 'text'" :label="$label" :value="$s($name)" :hint="$hint" autocomplete="off" />
                            @endif
                        @endforeach
                    </div>
                    @if (collect($provider['fields'])->contains(fn ($f) => in_array($f[0], ['sender_id', 'from'], true)))
                        <p class="text-xs text-amber-700">Saving a sender ID here does not make it approved. If the provider has not approved it, messages can be rejected or replaced with a generic sender. Use "Send test SMS" to confirm.</p>
                    @endif
                </fieldset>
            @endforeach

            <button class="btn-primary">Save settings</button>
        </form>

        <div class="space-y-6">
            <x-admin.test-result prefix="sms" />
            @unless (\App\Services\Communication\Sms\SmsManager::isConfigured())
                <p class="rounded-xl bg-amber-50 p-4 text-sm text-amber-900 ring-1 ring-amber-200">The selected provider is missing required fields. Save them before testing.</p>
            @endunless
            <section class="card space-y-4 p-6">
                <h2 class="font-semibold text-ink-900">Test</h2>
                <form method="POST" action="{{ route('admin.comm.sms.test-connection') }}">
                    @csrf
                    <button class="btn-dark w-full">Test connection</button>
                    <p class="mt-1 text-xs text-slate-500">Checks the saved credentials (balance or account lookup). Sends no SMS.</p>
                </form>
                <form method="POST" action="{{ route('admin.comm.sms.send-test') }}" class="space-y-3 border-t border-slate-100 pt-4">
                    @csrf
                    <x-form.input name="test_phone" label="Send a test SMS to" :value="auth()->user()->phone" required placeholder="08031234567" />
                    <button class="btn-secondary w-full">Send test SMS</button>
                    <p class="text-xs text-slate-500">This sends one real SMS and may be charged by your provider. The provider's response is shown and logged.</p>
                </form>
            </section>
            @include('admin.communication._audit', ['section' => 'sms'])
        </div>
    </div>
</x-layouts.app>
