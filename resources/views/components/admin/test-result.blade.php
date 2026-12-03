@props(['prefix', 'title' => 'Connection status'])
@php($s = fn ($k) => \App\Models\Setting::get($prefix.'_'.$k))
@php($ok = $s('last_test_ok'))
<div class="rounded-xl p-4 text-sm ring-1 {{ $ok === null ? 'bg-slate-50 ring-slate-200' : ($ok ? 'bg-emerald-50 ring-emerald-200' : 'bg-rose-50 ring-rose-200') }}">
    <div class="flex items-center gap-2">
        <span class="h-2.5 w-2.5 rounded-full {{ $ok === null ? 'bg-slate-400' : ($ok ? 'bg-emerald-500' : 'bg-rose-500') }}"></span>
        <p class="font-semibold text-ink-900">{{ $title }}: {{ $ok === null ? 'not tested yet' : ($ok ? 'working' : 'last test failed') }}</p>
    </div>
    @if ($s('last_test_at'))
        <p class="mt-1 text-xs text-slate-600">Last test {{ \Illuminate\Support\Carbon::parse($s('last_test_at'))->diffForHumans() }}: {{ $s('last_test_message') }}</p>
    @endif
    <p class="mt-1 text-xs text-slate-500">Last successful test: {{ $s('last_success_at') ? \Illuminate\Support\Carbon::parse($s('last_success_at'))->format('M j, Y g:i A') : 'never' }}</p>
</div>
