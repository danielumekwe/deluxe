@php($s = fn ($k) => \App\Models\Setting::get($k))
<x-layouts.app title="WhatsApp Contact">
    <x-page-header title="WhatsApp contact button" subtitle="A floating WhatsApp button on the public website. Clicking it opens a chat with your number in WhatsApp; no WhatsApp API is used and no messages are sent automatically." />

    <div class="grid gap-6 xl:grid-cols-3">
        <form method="POST" action="{{ route('admin.comm.whatsapp.update') }}" class="card space-y-6 p-6 xl:col-span-2">
            @csrf @method('PUT')
            <x-admin.toggle name="whatsapp_enabled" label="Show WhatsApp button on the website" description="Shown on public pages only, never in the dashboard." :checked="\App\Models\Setting::bool('whatsapp_enabled')" />
            <div class="grid gap-4 border-t border-slate-100 pt-6 sm:grid-cols-2">
                <x-form.input name="whatsapp_number" label="WhatsApp number" :value="$s('whatsapp_number')" placeholder="08031234567" hint="Spaces, dashes and a leading 0 are cleaned up automatically." />
                <x-form.input name="whatsapp_country_code" label="Default country code" :value="$s('whatsapp_country_code')" hint="Added to local numbers; 234 = Nigeria." />
                <x-form.textarea name="whatsapp_message" label="Pre-filled message" :value="$s('whatsapp_message')" rows="2" class="sm:col-span-2" />
                <x-form.input name="whatsapp_tooltip" label="Button tooltip" :value="$s('whatsapp_tooltip')" />
                <x-form.select name="whatsapp_position" label="Position" :options="\App\Support\WhatsApp::POSITIONS" :value="$s('whatsapp_position')" />
                <x-form.input name="whatsapp_availability" label="Availability message (optional)" :value="$s('whatsapp_availability')" placeholder="Mon–Sat, 8am–6pm" class="sm:col-span-2" hint="Shown under the tooltip, e.g. your WhatsApp support hours." />
            </div>
            <button class="btn-primary">Save settings</button>
        </form>

        <div class="space-y-6">
            <section class="card space-y-3 p-6 text-sm">
                <h2 class="font-semibold text-ink-900">Status</h2>
                @if (\App\Support\WhatsApp::visible())
                    <p class="flex items-center gap-2 text-emerald-700"><span class="h-2.5 w-2.5 rounded-full bg-emerald-500"></span> Visible on the website</p>
                    <p class="break-all text-xs text-slate-500">Link: {{ \App\Support\WhatsApp::url() }}</p>
                    <a href="{{ \App\Support\WhatsApp::url() }}" target="_blank" rel="noopener noreferrer" class="btn-secondary w-full">Open the link to check it</a>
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
