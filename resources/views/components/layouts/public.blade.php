@props(['title' => null, 'transparent' => false])
@php($services = \App\Support\Site::services())
@php($s = fn ($k) => \App\Models\Setting::get($k))
<!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ? $title.' · ' : '' }}{{ $s('company_name') }}</title>
    <meta name="description" content="Air, sea and land freight, warehousing and courier delivery with real-time tracking.">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-white font-sans text-slate-800 antialiased">
{{-- Top bar --}}
<div class="hidden bg-ink-950 text-xs text-slate-300 md:block">
    <div class="mx-auto flex h-10 max-w-7xl items-center justify-between px-4 sm:px-6 lg:px-8">
        <div class="flex items-center gap-6">
            <span class="flex items-center gap-1.5"><svg class="h-3.5 w-3.5 text-brand-500" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 6.75c0 8.284 6.716 15 15 15h2.25a2.25 2.25 0 0 0 2.25-2.25v-1.372c0-.516-.351-.966-.852-1.091l-4.423-1.106c-.44-.11-.902.055-1.173.417l-.97 1.293c-.282.376-.769.542-1.21.38a12.035 12.035 0 0 1-7.143-7.143c-.162-.441.004-.928.38-1.21l1.293-.97c.363-.271.527-.734.417-1.173L6.963 3.102a1.125 1.125 0 0 0-1.091-.852H4.5A2.25 2.25 0 0 0 2.25 4.5v2.25Z" /></svg>{{ $s('company_phone') }}</span>
            <span class="flex items-center gap-1.5"><svg class="h-3.5 w-3.5 text-brand-500" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 0 1-2.25 2.25h-15a2.25 2.25 0 0 1-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25m19.5 0v.243a2.25 2.25 0 0 1-1.07 1.916l-7.5 4.615a2.25 2.25 0 0 1-2.36 0L3.32 8.91a2.25 2.25 0 0 1-1.07-1.916V6.75" /></svg>{{ $s('company_email') }}</span>
            <span class="flex items-center gap-1.5"><svg class="h-3.5 w-3.5 text-brand-500" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" /></svg>Mon – Sat, 8:00 – 18:00</span>
        </div>
        <div class="flex items-center gap-5">
            @auth
                <a href="{{ route('dashboard') }}" class="hover:text-white">My dashboard</a>
            @else
                <a href="{{ route('login') }}" class="hover:text-white">Merchant sign in</a>
            @endauth
            <span class="h-4 w-px bg-white/15"></span>
            <a href="{{ route('contact.page') }}" class="font-semibold text-brand-500 hover:text-brand-200">Become a merchant →</a>
        </div>
    </div>
</div>

{{-- Main navigation --}}
<header data-site-header class="sticky top-0 z-50 border-b border-slate-100 bg-white/95 backdrop-blur transition-shadow">
    <div class="mx-auto flex h-20 max-w-7xl items-center justify-between gap-6 px-4 sm:px-6 lg:px-8">
        <a href="{{ route('home') }}" class="flex shrink-0 items-center gap-2.5">
            <x-logo class="h-10 w-10" />
            <span class="leading-tight"><span class="block text-xl font-bold tracking-tight text-ink-900">Delix</span><span class="block text-[10px] font-semibold uppercase tracking-[0.2em] text-slate-400">Logistics</span></span>
        </a>

        @php($link = 'relative py-7 text-[15px] font-semibold transition hover:text-brand-600')
        @php($on = 'text-brand-600 after:absolute after:inset-x-0 after:bottom-5 after:h-0.5 after:rounded-full after:bg-brand-600')
        <nav class="hidden items-center gap-8 lg:flex" aria-label="Main">
            <a href="{{ route('home') }}" class="{{ $link }} {{ request()->routeIs('home') ? $on : 'text-ink-900' }}">Home</a>
            <a href="{{ route('about') }}" class="{{ $link }} {{ request()->routeIs('about') ? $on : 'text-ink-900' }}">About Us</a>
            <div class="group relative">
                <a href="{{ route('services') }}" class="{{ $link }} {{ request()->routeIs('services*') ? $on : 'text-ink-900' }} flex items-center gap-1" aria-haspopup="true">
                    Services
                    <svg class="h-4 w-4 transition group-hover:rotate-180" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" /></svg>
                </a>
                <div class="invisible absolute left-1/2 top-full w-[520px] -translate-x-1/2 translate-y-2 opacity-0 transition duration-200 group-focus-within:visible group-focus-within:translate-y-0 group-focus-within:opacity-100 group-hover:visible group-hover:translate-y-0 group-hover:opacity-100">
                    <div class="grid grid-cols-2 gap-1 rounded-2xl border border-slate-100 bg-white p-3 shadow-2xl shadow-slate-900/10">
                        @foreach ($services as $slug => $svc)
                            <a href="{{ route('services.show', $slug) }}" class="group/item flex gap-3 rounded-xl p-3 transition hover:bg-brand-50">
                                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-ink-900 text-white transition group-hover/item:bg-brand-600">
                                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $svc['icon'] }}" /></svg>
                                </span>
                                <span><span class="block text-sm font-semibold text-ink-900">{{ $svc['title'] }}</span><span class="block text-xs leading-snug text-slate-500">{{ $svc['summary'] }}</span></span>
                            </a>
                        @endforeach
                    </div>
                </div>
            </div>
            <a href="{{ route('track') }}" class="{{ $link }} {{ request()->routeIs('track*') ? $on : 'text-ink-900' }}">Track</a>
            <a href="{{ route('contact.page') }}" class="{{ $link }} {{ request()->routeIs('contact*') ? $on : 'text-ink-900' }}">Contact</a>
        </nav>

        <div class="flex items-center gap-3">
            <a href="{{ route('contact.page') }}" class="btn-primary hidden rounded-full px-6 py-3 sm:inline-flex">Get a Quote</a>
            <button type="button" data-mobile-toggle class="rounded-lg p-2 text-ink-900 lg:hidden" aria-label="Open menu" aria-expanded="false">
                <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" /></svg>
            </button>
        </div>
    </div>
    {{-- Mobile menu --}}
    <div data-mobile-menu class="hidden border-t border-slate-100 bg-white px-4 pb-6 lg:hidden">
        <a href="{{ route('home') }}" class="block border-b border-slate-100 py-3 font-semibold text-ink-900">Home</a>
        <a href="{{ route('about') }}" class="block border-b border-slate-100 py-3 font-semibold text-ink-900">About Us</a>
        <details class="border-b border-slate-100">
            <summary class="flex cursor-pointer list-none items-center justify-between py-3 font-semibold text-ink-900">Services <span class="text-slate-400">+</span></summary>
            <div class="pb-3 pl-3">
                <a href="{{ route('services') }}" class="block py-1.5 text-sm text-slate-600">All services</a>
                @foreach ($services as $slug => $svc)<a href="{{ route('services.show', $slug) }}" class="block py-1.5 text-sm text-slate-600">{{ $svc['title'] }}</a>@endforeach
            </div>
        </details>
        <a href="{{ route('track') }}" class="block border-b border-slate-100 py-3 font-semibold text-ink-900">Track</a>
        <a href="{{ route('contact.page') }}" class="block border-b border-slate-100 py-3 font-semibold text-ink-900">Contact</a>
        <div class="mt-4 grid grid-cols-2 gap-2">
            <a href="{{ route('contact.page') }}" class="btn-primary">Get a Quote</a>
            <a href="{{ auth()->check() ? route('dashboard') : route('login') }}" class="btn-secondary">{{ auth()->check() ? 'Dashboard' : 'Sign in' }}</a>
        </div>
    </div>
</header>

<x-flash class="mx-auto max-w-7xl px-4 pt-4 empty:hidden" />
{{ $slot }}

{{-- Footer --}}
<footer class="relative overflow-hidden bg-ink-950 text-slate-400">
    <div class="pointer-events-none absolute -right-40 -top-40 h-96 w-96 rounded-full bg-brand-600/10 blur-3xl"></div>
    <div class="relative mx-auto grid max-w-7xl gap-10 px-4 py-16 sm:px-6 md:grid-cols-2 lg:grid-cols-4 lg:px-8">
        <div>
            <div class="flex items-center gap-2.5"><x-logo class="h-10 w-10" /><span class="text-xl font-bold text-white">Delix</span></div>
            <p class="mt-4 text-sm leading-relaxed">Air, sea and land freight, warehousing and courier delivery. Every shipment tracked at every step, every payout accounted for.</p>
            <a href="{{ route('track') }}" class="mt-5 inline-flex items-center gap-2 text-sm font-semibold text-brand-500 hover:text-brand-200">Track a shipment →</a>
        </div>
        <div>
            <p class="font-semibold text-white">Services</p>
            <ul class="mt-4 space-y-2.5 text-sm">
                @foreach ($services as $slug => $svc)<li><a href="{{ route('services.show', $slug) }}" class="hover:text-white">{{ $svc['title'] }}</a></li>@endforeach
                <li><a href="{{ route('services') }}" class="hover:text-white">Cash on Delivery</a></li>
            </ul>
        </div>
        <div>
            <p class="font-semibold text-white">Company</p>
            <ul class="mt-4 space-y-2.5 text-sm">
                <li><a href="{{ route('about') }}" class="hover:text-white">About us</a></li>
                <li><a href="{{ route('contact.page') }}" class="hover:text-white">Contact</a></li>
                <li><a href="{{ route('contact.page') }}" class="hover:text-white">Become a merchant</a></li>
                <li><a href="{{ route('login') }}" class="hover:text-white">Merchant & staff sign in</a></li>
            </ul>
        </div>
        <div>
            <p class="font-semibold text-white">Head office</p>
            <ul class="mt-4 space-y-2.5 text-sm">
                <li>{{ $s('company_address') }}</li>
                <li><a href="tel:{{ $s('company_phone') }}" class="hover:text-white">{{ $s('company_phone') }}</a></li>
                <li><a href="mailto:{{ $s('company_email') }}" class="hover:text-white">{{ $s('company_email') }}</a></li>
                <li>Mon – Sat, 8:00 – 18:00</li>
            </ul>
        </div>
    </div>
    <div class="relative border-t border-white/10">
        <p class="mx-auto max-w-7xl px-4 py-6 text-xs sm:px-6 lg:px-8">© {{ date('Y') }} {{ $s('company_name') }}. All rights reserved.</p>
    </div>
</footer>
<x-site-widgets />
</body>
</html>
