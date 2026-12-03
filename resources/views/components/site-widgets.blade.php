{{-- Floating WhatsApp click-to-chat button and live chat widget. Public pages only. --}}
@php($chat = \App\Support\ChatAvailability::enabled())
@php($chatSide = \App\Models\Setting::get('chat_position') === 'bottom-left' ? 'left' : 'right')
@if (\App\Support\WhatsApp::visible())
    @php($waSide = \App\Models\Setting::get('whatsapp_position') === 'bottom-left' ? 'left' : 'right')
    @php($stacked = $chat && $waSide === $chatSide)
    <a href="{{ \App\Support\WhatsApp::url() }}" target="_blank" rel="noopener noreferrer"
       aria-label="{{ \App\Models\Setting::get('whatsapp_tooltip') ?: 'Chat on WhatsApp' }}"
       class="group fixed z-40 grid h-14 w-14 place-items-center rounded-full bg-[#25D366] text-white shadow-lg shadow-black/20 transition hover:scale-105 hover:bg-[#1ebe5b] focus:outline-none focus-visible:ring-4 focus-visible:ring-[#25D366]/40 {{ $waSide === 'left' ? 'left-5' : 'right-5' }} {{ $stacked ? 'bottom-24' : 'bottom-5' }}" data-whatsapp-button>
        <svg class="h-7 w-7" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
        <span class="pointer-events-none absolute bottom-1/2 w-max max-w-[16rem] translate-y-1/2 rounded-lg bg-ink-900 px-3 py-2 text-left text-xs text-white opacity-0 shadow-lg transition group-hover:opacity-100 group-focus-visible:opacity-100 {{ $waSide === 'left' ? 'left-16' : 'right-16' }}">
            {{ \App\Models\Setting::get('whatsapp_tooltip') ?: 'Chat with us on WhatsApp' }}
            @if (\App\Models\Setting::get('whatsapp_availability'))<span class="block text-[11px] text-slate-300">{{ \App\Models\Setting::get('whatsapp_availability') }}</span>@endif
        </span>
    </a>
@endif

@if ($chat)
    @php($cfg = \App\Support\ChatAvailability::widgetConfig())
    <div class="fixed bottom-5 z-50 {{ $chatSide === 'left' ? 'left-5' : 'right-5' }}" style="--chat: {{ \App\Models\Setting::get('chat_color') }}"
         data-chat-widget data-config="{{ json_encode($cfg) }}" data-start="{{ route('chat.start') }}" data-poll="{{ route('chat.poll') }}" data-send="{{ route('chat.send') }}">
        <section data-chat-panel hidden role="dialog" aria-label="Live chat"
                 class="fixed inset-0 flex flex-col overflow-hidden bg-white shadow-2xl sm:absolute sm:inset-auto sm:bottom-20 sm:h-[34rem] sm:max-h-[calc(100vh-7rem)] sm:w-96 sm:rounded-2xl sm:ring-1 sm:ring-black/10 {{ $chatSide === 'left' ? 'sm:left-0' : 'sm:right-0' }}">
            <header class="flex items-center justify-between gap-3 px-4 py-3 text-white" style="background: var(--chat)">
                <div>
                    <p class="font-semibold">{{ $cfg['company'] }}</p>
                    <p class="flex items-center gap-1.5 text-xs text-white/85"><span data-chat-dot class="h-2 w-2 rounded-full {{ $cfg['online'] ? 'bg-emerald-300' : 'bg-white/50' }}"></span><span data-chat-status>{{ $cfg['online'] ? 'Online, we reply in minutes' : 'Offline, leave a message' }}</span></p>
                </div>
                <button type="button" data-chat-close class="rounded-lg p-1.5 hover:bg-white/15" aria-label="Close chat">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
                </button>
            </header>
            <div data-chat-log class="flex-1 space-y-3 overflow-y-auto bg-slate-50 p-4 text-sm" aria-live="polite">
                <div class="flex"><p class="max-w-[85%] rounded-2xl rounded-bl-sm bg-white px-3.5 py-2 text-slate-800 ring-1 ring-slate-200">{{ $cfg['welcome'] }}</p></div>
                @unless ($cfg['online'])
                    <p class="rounded-lg bg-amber-50 px-3 py-2 text-xs text-amber-900 ring-1 ring-amber-200">{{ $cfg['offline'] }}@if ($cfg['hours'])<br><span class="text-amber-700">Hours: {{ $cfg['hours'] }}</span>@endif</p>
                @endunless
            </div>
            <form data-chat-intro class="space-y-2 border-t border-slate-100 p-3" novalidate>
                <input name="website" tabindex="-1" autocomplete="off" class="hidden" aria-hidden="true">
                <input name="name" maxlength="100" placeholder="Your name{{ $cfg['require']['name'] ? '' : ' (optional)' }}" @required($cfg['require']['name']) class="input py-2 text-sm">
                <input name="email" type="email" maxlength="150" placeholder="Email{{ $cfg['require']['email'] ? '' : ' (optional)' }}" @required($cfg['require']['email']) class="input py-2 text-sm">
                <input name="phone" type="tel" maxlength="30" placeholder="Phone{{ $cfg['require']['phone'] ? '' : ' (optional)' }}" @required($cfg['require']['phone']) class="input py-2 text-sm">
                <textarea name="message" rows="2" maxlength="2000" required placeholder="How can we help?" class="input resize-none py-2 text-sm"></textarea>
                <p data-chat-error class="hidden text-xs text-rose-600"></p>
                <button class="w-full rounded-lg px-4 py-2 text-sm font-semibold text-white hover:opacity-90" style="background: var(--chat)">Start chat</button>
            </form>
            <form data-chat-compose hidden class="border-t border-slate-100 p-3">
                <input name="website" tabindex="-1" autocomplete="off" class="hidden" aria-hidden="true">
                <p data-chat-error class="mb-1 hidden text-xs text-rose-600"></p>
                <div class="flex items-end gap-2">
                    <textarea name="message" rows="1" maxlength="2000" required placeholder="Type a message…" class="input max-h-28 flex-1 resize-none py-2 text-sm"></textarea>
                    <button class="rounded-lg px-3 py-2 text-white hover:opacity-90" style="background: var(--chat)" aria-label="Send">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 12 3.269 3.125A59.769 59.769 0 0 1 21.485 12 59.768 59.768 0 0 1 3.27 20.875L5.999 12Zm0 0h7.5"/></svg>
                    </button>
                </div>
            </form>
        </section>
        <button type="button" data-chat-toggle aria-label="Open live chat" aria-expanded="false"
                class="relative grid h-14 w-14 place-items-center rounded-full text-white shadow-lg shadow-black/20 transition hover:scale-105 focus:outline-none focus-visible:ring-4 focus-visible:ring-black/20" style="background: var(--chat)">
            <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M8.625 12a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H8.25m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H12m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0h-.375M21 12c0 4.556-4.03 8.25-9 8.25a9.764 9.764 0 0 1-2.555-.337A5.972 5.972 0 0 1 5.41 20.97a5.969 5.969 0 0 1-.474-.065 4.48 4.48 0 0 0 .978-2.025c.09-.457-.133-.901-.467-1.226C3.93 16.178 3 14.189 3 12c0-4.556 4.03-8.25 9-8.25s9 3.694 9 8.25Z"/></svg>
            <span data-chat-badge hidden class="absolute -right-0.5 -top-0.5 grid h-5 min-w-5 place-items-center rounded-full bg-rose-600 px-1 text-[11px] font-bold ring-2 ring-white"></span>
        </button>
    </div>
@endif
