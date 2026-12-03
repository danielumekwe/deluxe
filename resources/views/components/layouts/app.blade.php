@props(['title' => null])
@php($user = auth()->user())
<!DOCTYPE html>
<html lang="en" class="h-full bg-slate-50">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ? $title.' · ' : '' }}{{ \App\Models\Setting::get('company_name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full font-sans text-slate-800 antialiased">
<div class="min-h-full lg:pl-64">
    <aside id="sidebar" class="no-print fixed inset-y-0 left-0 z-40 flex w-64 -translate-x-full flex-col bg-ink-950 transition-transform lg:translate-x-0">
        <a href="{{ route('dashboard') }}" class="flex h-16 items-center gap-2.5 px-6">
            <x-logo class="h-8 w-8" />
            <span class="text-lg font-bold tracking-tight text-white">Delix</span>
        </a>
        <div class="mx-4 mb-4 rounded-lg bg-white/5 px-3 py-2">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-brand-500">{{ $user->role->panel() }}</p>
            <p class="truncate text-xs text-slate-400">
                {{ $user->branch?->name ?? $user->merchant?->business_name ?? \App\Models\Setting::get('company_name') }}
            </p>
        </div>
        <nav class="flex-1 space-y-0.5 overflow-y-auto px-3">
            @foreach (\App\Support\Navigation::for($user) as $item)
                @if ($item['section'])
                    <p class="px-3 pb-1 pt-5 text-[11px] font-semibold uppercase tracking-wider text-slate-500">{{ $item['label'] }}</p>
                    @continue
                @endif
                @php($active = request()->routeIs(...$item['active']))
                <a href="{{ route($item['route']) }}"
                   class="group flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium {{ $active ? 'bg-brand-600 text-white' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                    <svg class="h-5 w-5 shrink-0 {{ $active ? 'text-white' : 'text-slate-500 group-hover:text-slate-300' }}" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $item['icon'] }}" /></svg>
                    <span class="flex-1">{{ $item['label'] }}</span>
                    @if ($item['badge'])<span data-chat-unread="{{ $item['badge'] }}" hidden class="rounded-full bg-rose-500 px-1.5 text-[11px] font-bold text-white"></span>@endif
                </a>
            @endforeach
        </nav>
        <div class="border-t border-white/10 p-3">
            <a href="{{ route('home') }}" target="_blank" class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm text-slate-400 hover:bg-white/5 hover:text-white">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 003 8.25v10.5A2.25 2.25 0 005.25 21h10.5A2.25 2.25 0 0018 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25" /></svg>
                View website
            </a>
        </div>
    </aside>

    <header class="no-print sticky top-0 z-30 flex h-16 items-center gap-4 border-b border-slate-200 bg-white/90 px-4 backdrop-blur sm:px-6 lg:px-8">
        <button type="button" data-sidebar-toggle class="-m-2 p-2 text-slate-600 lg:hidden" aria-label="Open menu">
            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" /></svg>
        </button>
        <form action="{{ route('parcels.index') }}" class="flex-1">
            <label class="relative block max-w-md">
                <span class="sr-only">Search parcels</span>
                <svg class="pointer-events-none absolute left-3 top-2.5 h-4 w-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" /></svg>
                <input name="q" value="{{ request('q') }}" class="input pl-9 bg-slate-50" placeholder="Search tracking code, recipient, phone…">
            </label>
        </form>
        <div class="flex items-center gap-3">
            <a href="{{ route('profile') }}" class="hidden text-right sm:block">
                <p class="text-sm font-semibold text-slate-900">{{ $user->name }}</p>
                <p class="text-xs text-slate-500">{{ $user->role->label() }}</p>
            </a>
            <a href="{{ route('profile') }}" class="flex h-9 w-9 items-center justify-center rounded-full bg-brand-100 text-sm font-bold text-brand-700">
                {{ str($user->name)->explode(' ')->map(fn ($p) => $p[0] ?? '')->take(2)->implode('') }}
            </a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="rounded-lg p-2 text-slate-500 hover:bg-slate-100 hover:text-slate-800" title="Sign out" aria-label="Sign out">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15m3 0l3-3m0 0l-3-3m3 3H9" /></svg>
                </button>
            </form>
        </div>
    </header>

    <main class="px-4 py-6 sm:px-6 lg:px-8">
        @include('partials.license-banner')
        @if (\App\Support\Demo::restricts($user))
            <div class="mb-4 rounded-lg bg-sky-50 px-4 py-3 text-sm text-sky-800 ring-1 ring-sky-200"><strong>Demo.</strong> Explore freely: book and move parcels, add merchants, record payouts, answer live chat. Passwords, users and system settings are locked, and the data resets every night.</div>
        @endif
        <x-flash />
        {{ $slot }}
    </main>
</div>
</body>
</html>
