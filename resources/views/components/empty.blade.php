@props(['message' => 'Nothing here yet.'])
<div class="px-6 py-14 text-center">
    <svg class="mx-auto h-10 w-10 text-slate-300" fill="none" viewBox="0 0 24 24" stroke-width="1.2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M21 7.5l-9-5.25L3 7.5m18 0l-9 5.25m9-5.25v9l-9 5.25M3 7.5l9 5.25M3 7.5v9l9 5.25m0-9v9" /></svg>
    <p class="mt-3 text-sm text-slate-500">{{ $message }}</p>
    {{ $slot }}
</div>
