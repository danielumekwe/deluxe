@php($badge = ['active' => 'bg-emerald-100 text-emerald-700', 'exempt' => 'bg-sky-100 text-sky-700', 'grace' => 'bg-amber-100 text-amber-700', 'expired' => 'bg-rose-100 text-rose-700', 'offline' => 'bg-rose-100 text-rose-700', 'locked' => 'bg-rose-100 text-rose-700'][$state->status] ?? 'bg-slate-100 text-slate-600')
@php($label = ['active' => 'Active', 'exempt' => 'Development copy', 'grace' => 'Active · check-in overdue', 'expired' => 'Expired · read-only', 'offline' => 'Not verified · read-only', 'locked' => 'Locked'][$state->status] ?? ucfirst($state->status))
<x-layouts.app title="License">
    <x-page-header title="License" />
    <div class="grid gap-6 lg:grid-cols-3">
        <div class="card space-y-5 p-6 lg:col-span-2">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="font-semibold text-ink-900">Status</h2>
                <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $badge }}">{{ $label }}</span>
            </div>
            @if ($state->message())<p class="text-sm text-slate-600">{{ $state->message() }}</p>@endif

            @if ($state->licensed())
            <dl class="grid gap-x-6 gap-y-3 text-sm sm:grid-cols-2">
                <div><dt class="text-slate-500">Licensed to</dt><dd class="font-medium text-ink-900">{{ $state->get('client') }}</dd></div>
                <div><dt class="text-slate-500">Domain</dt><dd class="font-mono text-ink-900">{{ $state->get('domain') }}</dd></div>
                <div><dt class="text-slate-500">Installation code</dt><dd class="font-mono text-ink-900">{{ $keyMasked }}</dd></div>
                <div><dt class="text-slate-500">Plan</dt><dd class="text-ink-900">{{ ucfirst($state->get('plan')) }}</dd></div>
                <div><dt class="text-slate-500">Expires</dt><dd class="text-ink-900">{{ $state->date('expires_at')?->toFormattedDateString() ?? 'Never (lifetime)' }}</dd></div>
                <div><dt class="text-slate-500">Support &amp; updates until</dt><dd class="text-ink-900">{{ $state->date('support_until')?->toFormattedDateString() ?? '—' }}</dd></div>
                <div><dt class="text-slate-500">Staff accounts</dt><dd class="text-ink-900">{{ $usage['staff'][0] }} of {{ $usage['staff'][1] ?? 'unlimited' }}</dd></div>
                <div><dt class="text-slate-500">Branches</dt><dd class="text-ink-900">{{ $usage['branches'][0] }} of {{ $usage['branches'][1] ?? 'unlimited' }}</dd></div>
                <div class="sm:col-span-2"><dt class="text-slate-500">Included features</dt><dd class="text-ink-900">
                    @php($names = ['sms' => 'SMS notifications', 'whatsapp' => 'WhatsApp Cloud API', 'live_chat' => 'Live chat'])
                    {{ collect($state->get('features', []))->map(fn ($f) => $names[$f] ?? $f)->implode(', ') ?: 'Core features' }}
                </dd></div>
            </dl>
            @endif

            <div class="border-t border-slate-100 pt-5 text-sm text-slate-600">
                <p>Last verified: <span class="text-ink-900">{{ $lastCheck ? \Carbon\Carbon::parse($lastCheck)->diffForHumans() : 'never' }}</span>
                    @if ($state->licensed()) · valid offline until {{ $state->date('valid_until')->addDays(\App\Licensing\Licensing::GRACE_DAYS)->toFormattedDateString() }}@endif</p>
                @if ($lastError)<p class="mt-1 text-rose-600">Last check failed: {{ $lastError }}</p>@endif
                @if ($state->licensed())
                <form method="POST" action="{{ route('admin.license.check') }}" class="mt-3">@csrf<button class="btn-secondary">Check now</button></form>
                @endif
            </div>
        </div>

        <aside class="space-y-6">
            <div class="card space-y-2 p-6 text-sm text-slate-600">
                <h2 class="font-semibold text-ink-900">How licensing works</h2>
                <p>This site checks its license with {{ $server }} once a day. Only the domain, version and counts (users, branches, parcels) are sent: never customer or parcel details.</p>
                <p>If the check can't connect, everything keeps working for {{ \App\Licensing\Licensing::GRACE_DAYS }} days after the license's validity window ends.</p>
                <p class="text-xs text-slate-400">Delix {{ $version }}</p>
            </div>
            @if ($state->licensed())
            <form method="POST" action="{{ route('admin.license.deactivate') }}" class="card space-y-3 p-6" onsubmit="return confirm('Deactivate this site? It will stop working until a code is entered again.')">
                @csrf
                <h2 class="font-semibold text-ink-900">Move to another domain</h2>
                <p class="text-sm text-slate-600">Deactivate here first to free your code, then install on the new domain with the same code. Data stays in this database.</p>
                <x-form.input name="confirm" label="Type DEACTIVATE to confirm" autocomplete="off" />
                <button class="btn w-full bg-rose-600 text-white hover:bg-rose-700">Deactivate this site</button>
            </form>
            @endif
        </aside>
    </div>
</x-layouts.app>
