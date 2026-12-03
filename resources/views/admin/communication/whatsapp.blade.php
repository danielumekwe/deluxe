@php($s = fn ($k) => \App\Models\Setting::get($k))
<x-layouts.app title="WhatsApp Settings">
    <x-page-header title="WhatsApp settings" subtitle="Two independent features: a click-to-chat button on your website, and automated notifications through the official WhatsApp Business Platform (Cloud API)." />
    @include('partials.feature-locked', ['feature' => 'whatsapp', 'name' => 'WhatsApp Cloud API messaging'])

    <div class="grid gap-6 xl:grid-cols-3">
        <div class="space-y-6 xl:col-span-2">
            {{-- Cloud API --}}
            <form method="POST" action="{{ route('admin.comm.whatsapp.api.update') }}" class="card space-y-6 p-6">
                @csrf @method('PUT')
                <div>
                    <h2 class="text-lg font-semibold text-ink-900">WhatsApp Business Platform (Cloud API)</h2>
                    <p class="mt-1 text-sm text-slate-500">Sends parcel notifications as <strong>approved message templates</strong>, which WhatsApp allows outside the 24-hour customer service window.</p>
                </div>
                <x-admin.toggle name="whatsapp_api_enabled" label="Send WhatsApp notifications" description="Only events you map to an approved template in Notification Templates are sent." :checked="\App\Models\Setting::bool('whatsapp_api_enabled')" />
                <div class="rounded-lg bg-sky-50 p-3 text-xs leading-relaxed text-sky-900 ring-1 ring-sky-200">
                    In <strong>Meta for Developers → your app → WhatsApp → API Setup</strong> copy the <em>Phone Number ID</em> and <em>WhatsApp Business Account ID</em>.
                    Create a <strong>System User</strong> in Business Settings with the <code>whatsapp_business_messaging</code> and <code>whatsapp_business_management</code> permissions and generate a permanent token (temporary tokens expire after 24 hours).
                    The <em>App secret</em> is under App settings → Basic; it is required to verify webhook signatures.
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-form.input name="whatsapp_api_phone_number_id" label="Phone Number ID *" :value="$s('whatsapp_api_phone_number_id')" autocomplete="off" />
                    <x-form.input name="whatsapp_api_business_account_id" label="WhatsApp Business Account ID" :value="$s('whatsapp_api_business_account_id')" hint="Needed to sync message templates." autocomplete="off" />
                    <x-admin.secret name="whatsapp_api_access_token" label="Access token *" key="whatsapp_api_access_token" hint="Permanent System User token. Stored encrypted." class="sm:col-span-2" />
                    <x-admin.secret name="whatsapp_api_app_secret" label="App secret" key="whatsapp_api_app_secret" hint="Used to check X-Hub-Signature-256 on webhooks." />
                    <x-admin.secret name="whatsapp_api_verify_token" label="Webhook verify token" key="whatsapp_api_verify_token" hint="Any random string (12+ characters); enter the same value in Meta." />
                    <x-form.input name="whatsapp_api_version" label="Graph API version" :value="$s('whatsapp_api_version')" hint="e.g. v21.0" />
                    <div>
                        <p class="label">Webhook callback URL</p>
                        <p class="break-all rounded-lg bg-slate-50 px-3 py-2 font-mono text-xs text-slate-700 ring-1 ring-slate-200">{{ route('webhooks.whatsapp') }}</p>
                        <p class="mt-1 text-xs text-slate-500">In Meta, subscribe this app to the <code>messages</code> webhook field to receive delivery status.</p>
                    </div>
                </div>
                <button class="btn-primary">Save API settings</button>
            </form>

            {{-- Templates --}}
            <section class="card overflow-hidden">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 p-5">
                    <div>
                        <h2 class="font-semibold text-ink-900">Message templates</h2>
                        <p class="text-xs text-slate-500">Templates are created and approved in WhatsApp Manager. This list is a copy; editing here never submits or approves a template.</p>
                    </div>
                    <form method="POST" action="{{ route('admin.comm.whatsapp.templates.sync') }}">@csrf<button class="btn-secondary">Sync from WhatsApp</button></form>
                </div>
                <table class="min-w-full divide-y divide-slate-100 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <tr><th class="px-4 py-2">Template</th><th class="px-4 py-2">Status</th><th class="px-4 py-2">Body</th><th class="px-4 py-2"></th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($templates as $t)
                            <tr class="align-top">
                                <td class="px-4 py-3"><p class="font-mono text-xs font-semibold text-ink-900">{{ $t->name }}</p><p class="text-xs text-slate-500">{{ $t->language }} · {{ $t->category ?? '—' }} · {{ $t->parameter_count }} parameter(s)</p></td>
                                <td class="px-4 py-3">
                                    <span class="rounded px-1.5 py-0.5 text-[11px] font-semibold {{ $t->status === 'APPROVED' ? 'bg-emerald-100 text-emerald-800' : ($t->usable() ? 'bg-slate-100 text-slate-700' : 'bg-amber-100 text-amber-800') }}">{{ $t->statusLabel() }}</span>
                                    @if ($t->unsupported_reason)<p class="mt-1 text-xs text-amber-700">Not usable: {{ $t->unsupported_reason }}</p>@endif
                                </td>
                                <td class="max-w-md px-4 py-3 text-xs text-slate-600">{{ \Illuminate\Support\Str::limit($t->body ?? '—', 160) }}</td>
                                <td class="px-4 py-3 text-right">
                                    <form method="POST" action="{{ route('admin.comm.whatsapp.templates.destroy', $t) }}" data-confirm="Remove {{ $t->name }} from this app? Events mapped to it stop sending WhatsApp.">@csrf @method('DELETE')<button class="text-xs font-semibold text-rose-700 hover:underline">Remove</button></form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-4 py-8 text-center text-slate-500">No templates yet. Sync from WhatsApp, or add one below.</td></tr>
                        @endforelse
                    </tbody>
                </table>
                <details class="border-t border-slate-100 p-5">
                    <summary class="cursor-pointer text-sm font-semibold text-ink-900">Add a template manually</summary>
                    <form method="POST" action="{{ route('admin.comm.whatsapp.templates.store') }}" class="mt-4 grid gap-4 sm:grid-cols-2">
                        @csrf
                        <x-form.input name="name" label="Template name (exact)" placeholder="parcel_update" />
                        <x-form.input name="language" label="Language code" placeholder="en" />
                        <x-form.textarea name="body" label="Body text (optional, for preview), with {{ '{' }}{1}} placeholders" rows="2" class="sm:col-span-2" />
                        <x-form.input name="parameter_count" type="number" min="0" max="20" label="Number of body parameters (if no body)" />
                        <div class="flex items-end"><button class="btn-secondary w-full">Add template</button></div>
                    </form>
                </details>
            </section>

            {{-- Click to chat --}}
            <form method="POST" action="{{ route('admin.comm.whatsapp.update') }}" class="card space-y-6 p-6">
                @csrf @method('PUT')
                <div>
                    <h2 class="text-lg font-semibold text-ink-900">Click-to-chat button</h2>
                    <p class="mt-1 text-sm text-slate-500">A floating WhatsApp button on the public website that opens a chat with your number (wa.me link).</p>
                </div>
                <x-admin.toggle name="whatsapp_enabled" label="Show WhatsApp button on the website" description="Shown on public pages only, never in the dashboard." :checked="\App\Models\Setting::bool('whatsapp_enabled')" />
                <div class="grid gap-4 border-t border-slate-100 pt-6 sm:grid-cols-2">
                    <x-form.input name="whatsapp_number" label="WhatsApp number" :value="$s('whatsapp_number')" placeholder="08031234567" hint="Spaces, dashes and a leading 0 are cleaned up automatically." />
                    <x-form.input name="whatsapp_country_code" label="Default country code" :value="$s('whatsapp_country_code')" hint="Also used for customer numbers in WhatsApp notifications; 234 = Nigeria." />
                    <x-form.textarea name="whatsapp_message" label="Pre-filled message" :value="$s('whatsapp_message')" rows="2" class="sm:col-span-2" />
                    <x-form.input name="whatsapp_tooltip" label="Button tooltip" :value="$s('whatsapp_tooltip')" />
                    <x-form.select name="whatsapp_position" label="Position" :options="\App\Support\WhatsApp::POSITIONS" :value="$s('whatsapp_position')" />
                    <x-form.input name="whatsapp_availability" label="Availability message (optional)" :value="$s('whatsapp_availability')" placeholder="Mon–Sat, 8am–6pm" class="sm:col-span-2" />
                </div>
                <button class="btn-primary">Save button settings</button>
            </form>
        </div>

        <div class="space-y-6">
            <x-admin.test-result prefix="whatsapp_api" title="Cloud API status" />
            <section class="card space-y-4 p-6">
                <h2 class="font-semibold text-ink-900">Test the Cloud API</h2>
                <form method="POST" action="{{ route('admin.comm.whatsapp.test-connection') }}">
                    @csrf<button class="btn-dark w-full">Test connection</button>
                    <p class="mt-1 text-xs text-slate-500">Reads your phone number's details from WhatsApp. Sends nothing.</p>
                </form>
                <form method="POST" action="{{ route('admin.comm.whatsapp.send-test') }}" class="space-y-3 border-t border-slate-100 pt-4">
                    @csrf
                    <x-form.input name="test_phone" label="Send a template to" :value="auth()->user()->phone" placeholder="08031234567" />
                    <x-form.select name="test_template_id" label="Template" :options="$templates->filter->usable()->mapWithKeys(fn ($t) => [$t->id => $t->label()])->all()" placeholder="Choose an approved template" />
                    <x-form.input name="test_parameters" label="Parameter values, separated by |" placeholder="Ada|DLX-123" />
                    <button class="btn-secondary w-full" @disabled($templates->filter->usable()->isEmpty())>Send test message</button>
                    <p class="text-xs text-slate-500">Sends one real WhatsApp message (charged per WhatsApp pricing). The recipient must have WhatsApp.</p>
                </form>
            </section>
            <section class="card space-y-2 p-6 text-sm">
                <h2 class="font-semibold text-ink-900">Click-to-chat button</h2>
                @if (\App\Support\WhatsApp::visible())
                    <p class="flex items-center gap-2 text-emerald-700"><span class="h-2.5 w-2.5 rounded-full bg-emerald-500"></span> Visible on the website</p>
                    <a href="{{ \App\Support\WhatsApp::url() }}" target="_blank" rel="noopener noreferrer" class="break-all text-xs text-brand-700 hover:underline">{{ \App\Support\WhatsApp::url() }}</a>
                @elseif (\App\Models\Setting::bool('whatsapp_enabled'))
                    <p class="text-amber-700">Enabled, but hidden: the number is missing or invalid.</p>
                @else
                    <p class="text-slate-500">Hidden (disabled).</p>
                @endif
            </section>
            @include('admin.communication._audit', ['section' => 'whatsapp'])
        </div>
    </div>
</x-layouts.app>
