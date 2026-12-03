@props(['title' => null])
<!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ? $title.' · ' : '' }}{{ \App\Models\Setting::get('company_name') }}</title>
    <meta name="description" content="Parcel delivery with event-based tracking, fast payouts and real-time notifications.">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-white font-sans text-slate-800 antialiased">
<header class="sticky top-0 z-40 border-b border-slate-100 bg-white/90 backdrop-blur">
    <div class="mx-auto flex h-16 max-w-7xl items-center justify-between px-4 sm:px-6 lg:px-8">
        <a href="{{ route('home') }}" class="flex items-center gap-2.5">
            <x-logo class="h-8 w-8" />
            <span class="text-lg font-bold tracking-tight text-ink-900">Delix</span>
        </a>
        <nav class="hidden items-center gap-8 text-sm font-medium text-slate-600 md:flex">
            <a href="{{ route('home') }}#services" class="hover:text-ink-900">Services</a>
            <a href="{{ route('home') }}#how" class="hover:text-ink-900">How it works</a>
            <a href="{{ route('home') }}#pricing" class="hover:text-ink-900">Pricing</a>
            <a href="{{ route('track') }}" class="hover:text-ink-900">Track</a>
            <a href="{{ route('home') }}#contact" class="hover:text-ink-900">Contact</a>
        </nav>
        @auth
            <a href="{{ route('dashboard') }}" class="btn-dark">Dashboard</a>
        @else
            <a href="{{ route('login') }}" class="btn-dark">Sign in</a>
        @endauth
    </div>
</header>
<x-flash class="mx-auto max-w-7xl px-4 pt-4" />
{{ $slot }}
<footer class="bg-ink-950 text-slate-400">
    <div class="mx-auto grid max-w-7xl gap-8 px-4 py-12 sm:px-6 md:grid-cols-4 lg:px-8">
        <div class="md:col-span-2">
            <div class="flex items-center gap-2.5"><x-logo class="h-8 w-8" /><span class="text-lg font-bold text-white">Delix</span></div>
            <p class="mt-3 max-w-sm text-sm">{{ \App\Models\Setting::get('company_name') }}: pickups, deliveries and payouts, tracked at every step.</p>
        </div>
        <div class="text-sm">
            <p class="font-semibold text-white">Contact</p>
            <p class="mt-3">{{ \App\Models\Setting::get('company_phone') }}</p>
            <p>{{ \App\Models\Setting::get('company_email') }}</p>
            <p>{{ \App\Models\Setting::get('company_address') }}</p>
        </div>
        <div class="text-sm">
            <p class="font-semibold text-white">Quick links</p>
            <p class="mt-3"><a href="{{ route('track') }}" class="hover:text-white">Track a parcel</a></p>
            <p><a href="{{ route('login') }}" class="hover:text-white">Merchant sign in</a></p>
            <p><a href="{{ route('home') }}#contact" class="hover:text-white">Become a merchant</a></p>
        </div>
    </div>
    <p class="border-t border-white/10 py-6 text-center text-xs">© {{ date('Y') }} {{ \App\Models\Setting::get('company_name') }}</p>
</footer>
</body>
</html>
