@php($s = fn ($k) => \App\Models\Setting::get($k))
<x-layouts.app title="Email / SMTP">
    <x-page-header title="Email / SMTP settings" subtitle="Send parcel notifications and system email through your own mail server. Settings apply immediately; .env is not changed." />

    <div class="grid gap-6 xl:grid-cols-3">
        <form method="POST" action="{{ route('admin.comm.mail.update') }}" class="card space-y-6 p-6 xl:col-span-2" data-mail-form>
            @csrf @method('PUT')
            <x-admin.toggle name="mail_enabled" label="Send email notifications" description="When off, no notification email is sent. Settings are kept." :checked="\App\Models\Setting::bool('mail_enabled')" />

            <div class="border-t border-slate-100 pt-6">
                <div class="flex flex-wrap items-end justify-between gap-3">
                    <h2 class="font-semibold text-ink-900">Mail server</h2>
                    <label class="text-xs text-slate-500">Fill from provider
                        <select class="input mt-1 w-52 py-1.5 text-xs" data-mail-preset>
                            <option value="">Choose…</option>
                            @foreach ($presets as $key => [$label, $host, $port, $enc, $help])
                                <option value="{{ $key }}" data-host="{{ $host }}" data-port="{{ $port }}" data-enc="{{ $enc }}" data-help="{{ $help }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </label>
                </div>
                <p data-preset-help class="mt-3 hidden rounded-lg bg-sky-50 p-3 text-xs text-sky-900 ring-1 ring-sky-200"></p>
                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <x-form.select name="mail_driver" label="Mail driver" :options="\App\Services\Communication\MailSettings::DRIVERS" :value="$s('mail_driver')" />
                    <x-form.select name="mail_encryption" label="Encryption" :options="\App\Services\Communication\MailSettings::ENCRYPTION" :value="$s('mail_encryption')" />
                    <x-form.input name="mail_host" label="SMTP host" :value="$s('mail_host')" placeholder="smtp.example.com" />
                    <x-form.input name="mail_port" type="number" label="SMTP port" :value="$s('mail_port')" />
                    <x-form.input name="mail_username" label="SMTP username" :value="$s('mail_username')" autocomplete="off" />
                    <x-admin.secret name="mail_password" label="SMTP password" key="mail_password" hint="Stored encrypted. Never shown again." />
                    <x-form.input name="mail_timeout" type="number" label="Connection timeout (seconds)" :value="$s('mail_timeout')" min="5" max="60" />
                </div>
            </div>

            <div class="border-t border-slate-100 pt-6">
                <h2 class="font-semibold text-ink-900">Sender</h2>
                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <x-form.input name="mail_from_address" type="email" label="Sender email" :value="$s('mail_from_address')" required hint="Must be an address your provider lets you send from." />
                    <x-form.input name="mail_from_name" label="Sender name" :value="$s('mail_from_name')" :placeholder="$s('company_name')" />
                    <x-form.input name="mail_reply_to" type="email" label="Reply-to email (optional)" :value="$s('mail_reply_to')" />
                </div>
            </div>
            <button class="btn-primary">Save settings</button>
        </form>

        <div class="space-y-6">
            <x-admin.test-result prefix="mail" />
            <section class="card space-y-4 p-6">
                <h2 class="font-semibold text-ink-900">Test</h2>
                <form method="POST" action="{{ route('admin.comm.mail.test-connection') }}">
                    @csrf
                    <button class="btn-dark w-full">Test connection</button>
                    <p class="mt-1 text-xs text-slate-500">Connects and signs in to the saved server without sending mail.</p>
                </form>
                <form method="POST" action="{{ route('admin.comm.mail.send-test') }}" class="space-y-3 border-t border-slate-100 pt-4">
                    @csrf
                    <x-form.input name="test_email" type="email" label="Send a test email to" :value="auth()->user()->email" required />
                    <button class="btn-secondary w-full">Send test email</button>
                    <p class="text-xs text-slate-500">"Accepted" means the server took the message; delivery to the inbox is up to the receiving provider.</p>
                </form>
            </section>
            @include('admin.communication._audit', ['section' => 'mail'])
        </div>
    </div>
</x-layouts.app>
