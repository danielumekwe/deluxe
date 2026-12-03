@php($s = fn ($k) => \App\Models\Setting::get($k))
@php($days = old('chat_days', \App\Support\ChatAvailability::days()))
<x-layouts.app title="Live Chat Settings">
    <x-page-header title="Website live chat" subtitle="A chat widget on the public website. Messages arrive in the Live Chat inbox. Works on any host: the widget checks for replies every few seconds (no WebSockets needed).">
        <x-slot:actions><a href="{{ route('admin.comm.chat.index') }}" class="btn-secondary">Open inbox</a></x-slot:actions>
    </x-page-header>
    @include('partials.feature-locked', ['feature' => 'live_chat', 'name' => 'live chat'])

    <form method="POST" action="{{ route('admin.comm.chat.settings.update') }}" class="grid gap-6 xl:grid-cols-3">
        @csrf @method('PUT')
        <div class="card space-y-6 p-6 xl:col-span-2">
            <x-admin.toggle name="chat_enabled" label="Show live chat on the website" description="Public pages only. When off, existing conversations stay in the inbox." :checked="\App\Models\Setting::bool('chat_enabled')" />

            <div class="space-y-4 border-t border-slate-100 pt-6">
                <h2 class="font-semibold text-ink-900">Messages</h2>
                <x-form.input name="chat_welcome" label="Welcome message" :value="$s('chat_welcome')" required />
                <x-form.textarea name="chat_greeting" label="Automatic greeting after the first message (online)" :value="$s('chat_greeting')" rows="2" />
                <x-form.textarea name="chat_offline_message" label="Offline message" :value="$s('chat_offline_message')" rows="2" />
            </div>

            <div class="space-y-4 border-t border-slate-100 pt-6">
                <h2 class="font-semibold text-ink-900">Availability</h2>
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-form.select name="chat_availability" label="Status" :options="\App\Support\ChatAvailability::MODES" :value="$s('chat_availability')" />
                    <x-form.select name="chat_timezone" label="Timezone" :options="array_combine(timezone_identifiers_list(), timezone_identifiers_list())" :value="$s('chat_timezone')" />
                    <x-form.input name="chat_open_time" type="time" label="Opens at" :value="$s('chat_open_time')" required />
                    <x-form.input name="chat_close_time" type="time" label="Closes at" :value="$s('chat_close_time')" required />
                </div>
                <div>
                    <p class="label">Working days</p>
                    <div class="flex flex-wrap gap-3">
                        @foreach (\App\Support\ChatAvailability::DAYS as $n => $label)
                            <label class="flex items-center gap-1.5 text-sm"><input type="checkbox" name="chat_days[]" value="{{ $n }}" @checked(in_array($n, array_map('intval', (array) $days), true)) class="rounded border-slate-300 text-brand-600"> {{ $label }}</label>
                        @endforeach
                    </div>
                </div>
                <p class="text-xs text-slate-500">Right now the widget shows: <strong>{{ \App\Support\ChatAvailability::online() ? 'Online' : 'Offline' }}</strong>. Visitors can always leave a message.</p>
            </div>

            <div class="space-y-4 border-t border-slate-100 pt-6">
                <h2 class="font-semibold text-ink-900">Visitor details</h2>
                <x-admin.toggle name="chat_require_name" label="Require name" :checked="\App\Models\Setting::bool('chat_require_name')" />
                <x-admin.toggle name="chat_require_email" label="Require email" :checked="\App\Models\Setting::bool('chat_require_email')" />
                <x-admin.toggle name="chat_require_phone" label="Require phone number" :checked="\App\Models\Setting::bool('chat_require_phone')" />
            </div>
        </div>

        <div class="space-y-6">
            <section class="card space-y-4 p-6">
                <h2 class="font-semibold text-ink-900">Appearance & behaviour</h2>
                <div>
                    <label for="chat_color" class="label">Widget colour</label>
                    <input id="chat_color" name="chat_color" type="color" value="{{ old('chat_color', $s('chat_color')) }}" class="h-10 w-20 cursor-pointer rounded border border-slate-300">
                    @error('chat_color')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>
                <x-form.select name="chat_position" label="Position" :options="\App\Support\WhatsApp::POSITIONS" :value="$s('chat_position')" hint="If the WhatsApp button is on the same side, it moves up automatically." />
                <x-form.input name="chat_poll_seconds" type="number" min="3" max="60" label="Check for new messages every (seconds)" :value="$s('chat_poll_seconds')" hint="Lower is faster but uses more server requests." />
                <x-form.input name="chat_retention_days" type="number" min="7" max="3650" label="Delete resolved chats after (days)" :value="$s('chat_retention_days')" hint="Runs daily through the scheduler (chat:prune)." />
            </section>
            <button class="btn-primary w-full">Save settings</button>
            @include('admin.communication._audit', ['section' => 'chat'])
        </div>
    </form>
</x-layouts.app>
