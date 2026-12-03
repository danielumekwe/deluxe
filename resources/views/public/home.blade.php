@php($services = \App\Support\Site::services())
@php($photo = fn ($id, $w = 1600, $h = 0) => \App\Support\Site::photo($id, $w, $h))
<x-layouts.public>
    {{-- ===== Hero slider ===== --}}
    <section data-slider class="relative h-[760px] overflow-hidden bg-ink-950 sm:h-[640px] lg:h-[720px]" aria-roledescription="carousel" aria-label="Highlights">
        @foreach (\App\Support\Site::slides() as $i => $slide)
            <div data-slide class="slide absolute inset-0 {{ $i === 0 ? 'is-active' : '' }}" aria-hidden="{{ $i === 0 ? 'false' : 'true' }}">
                <img src="{{ $photo($slide['photo'], 2000) }}" alt="" class="slide-img absolute inset-0 h-full w-full object-cover" @if ($i > 0) loading="lazy" @endif>
                <div class="absolute inset-0 bg-gradient-to-r from-ink-950/95 via-ink-950/70 to-ink-950/10"></div>
                <div class="absolute inset-0 bg-gradient-to-t from-ink-950/80 via-transparent to-transparent"></div>
                <div class="relative mx-auto flex h-full max-w-7xl items-center px-4 pb-44 sm:px-6 sm:pb-20 lg:px-8">
                    <div class="max-w-2xl">
                        <p class="slide-in inline-flex items-center gap-2 rounded-full border border-white/20 bg-white/10 px-4 py-1.5 text-xs font-semibold uppercase tracking-[0.2em] text-white backdrop-blur" style="--d: 0ms">
                            <span class="h-1.5 w-1.5 rounded-full bg-brand-500"></span>{{ $slide['eyebrow'] }}
                        </p>
                        <h1 class="slide-in mt-6 text-5xl font-bold leading-[1.05] tracking-tight text-white sm:text-6xl lg:text-7xl" style="--d: 120ms">{!! $slide['title'] !!}</h1>
                        <p class="slide-in mt-6 max-w-xl text-lg leading-relaxed text-slate-300" style="--d: 240ms">{{ $slide['text'] }}</p>
                        <div class="slide-in mt-9 flex flex-wrap gap-3" style="--d: 360ms">
                            <a href="{{ route($slide['cta'][1], $slide['cta'][2]) }}" class="btn-primary rounded-full px-7 py-3.5 text-base">{{ $slide['cta'][0] }} →</a>
                            <a href="{{ route('contact.page') }}" class="btn rounded-full border border-white/30 px-7 py-3.5 text-base text-white backdrop-blur hover:bg-white hover:text-ink-900">Get a quote</a>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach

        {{-- Controls --}}
        <div class="absolute inset-x-0 bottom-28 z-10 mx-auto flex max-w-7xl items-center justify-between px-4 sm:px-6 lg:px-8">
            <div class="flex items-center gap-3">
                @foreach (\App\Support\Site::slides() as $i => $slide)
                    <button type="button" data-slide-dot="{{ $i }}" class="slide-dot group relative h-1 w-14 overflow-hidden rounded-full bg-white/25 {{ $i === 0 ? 'is-active' : '' }}" aria-label="Show slide {{ $i + 1 }}: {{ $slide['eyebrow'] }}">
                        <span class="absolute inset-y-0 left-0 w-0 rounded-full bg-brand-500"></span>
                    </button>
                @endforeach
            </div>
            <div class="flex gap-2">
                <button type="button" data-slide-prev class="flex h-12 w-12 items-center justify-center rounded-full border border-white/30 text-white backdrop-blur transition hover:border-brand-500 hover:bg-brand-600" aria-label="Previous slide">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5" /></svg>
                </button>
                <button type="button" data-slide-next class="flex h-12 w-12 items-center justify-center rounded-full border border-white/30 text-white backdrop-blur transition hover:border-brand-500 hover:bg-brand-600" aria-label="Next slide">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" /></svg>
                </button>
            </div>
        </div>
    </section>

    {{-- ===== Tracking box (overlaps hero) ===== --}}
    <section id="track" class="relative z-20 -mt-20 px-4 sm:px-6 lg:px-8">
        <div class="mx-auto max-w-6xl overflow-hidden rounded-2xl bg-white shadow-2xl shadow-ink-900/20 ring-1 ring-slate-100">
            <div class="grid lg:grid-cols-[1fr_auto]">
                <form action="{{ route('track') }}" class="p-6 sm:p-8">
                    <div class="flex items-center gap-3">
                        <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-brand-600 text-white">
                            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" /><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1 1 15 0Z" /></svg>
                        </span>
                        <div>
                            <h2 class="text-xl font-bold text-ink-900">Track your shipment</h2>
                            <p class="text-sm text-slate-500">Enter the tracking code from your SMS, email or receipt.</p>
                        </div>
                    </div>
                    <div class="mt-5 flex flex-col gap-3 sm:flex-row">
                        <label class="relative flex-1">
                            <span class="sr-only">Tracking code</span>
                            <svg class="pointer-events-none absolute left-4 top-1/2 h-5 w-5 -translate-y-1/2 text-slate-400" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" /></svg>
                            <input name="code" required autocomplete="off" class="h-14 w-full rounded-xl border-0 bg-slate-50 pl-12 pr-4 font-mono text-base uppercase tracking-wider text-ink-900 ring-1 ring-slate-200 placeholder:font-sans placeholder:normal-case placeholder:tracking-normal placeholder:text-slate-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-500" placeholder="e.g. DLX261203K7QPA">
                        </label>
                        <button class="btn-primary h-14 rounded-xl px-10 text-base">Track</button>
                    </div>
                </form>
                <div class="grid grid-cols-3 divide-x divide-white/10 bg-ink-900 text-center text-white lg:w-[400px]">
                    <div class="flex flex-col justify-center p-5"><p class="text-3xl font-bold" data-count="{{ $stats['delivered'] }}">{{ number_format($stats['delivered']) }}</p><p class="mt-1 text-xs text-slate-400">Parcels delivered</p></div>
                    <div class="flex flex-col justify-center p-5"><p class="text-3xl font-bold"><span data-count="{{ $stats['rate'] }}">{{ $stats['rate'] }}</span>%</p><p class="mt-1 text-xs text-slate-400">On-time success</p></div>
                    <div class="flex flex-col justify-center p-5"><p class="text-3xl font-bold" data-count="{{ $stats['branches'] }}">{{ $stats['branches'] }}</p><p class="mt-1 text-xs text-slate-400">Branches</p></div>
                </div>
            </div>
        </div>
    </section>

    {{-- ===== Services ===== --}}
    <section class="py-24">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col justify-between gap-6 md:flex-row md:items-end" data-reveal>
                <div class="max-w-2xl">
                    <p class="eyebrow">What we do</p>
                    <h2 class="mt-3 text-4xl font-bold tracking-tight text-ink-900 sm:text-5xl">Logistics for every route, every load</h2>
                </div>
                <a href="{{ route('services') }}" class="btn-secondary rounded-full px-6 py-3">All services →</a>
            </div>
            <div class="mt-14 grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($services as $slug => $svc)
                    <a href="{{ route('services.show', $slug) }}" data-reveal style="--d: {{ $loop->index * 100 }}ms" class="group relative flex h-[440px] flex-col justify-end overflow-hidden rounded-2xl bg-ink-900">
                        <img src="{{ $photo($svc['photo'], 700, 900) }}" alt="{{ $svc['title'] }}" loading="lazy" class="absolute inset-0 h-full w-full object-cover transition duration-700 group-hover:scale-110">
                        <div class="absolute inset-0 bg-gradient-to-t from-ink-950 via-ink-950/50 to-transparent transition group-hover:via-ink-950/70"></div>
                        <div class="relative p-6">
                            <span class="flex h-12 w-12 items-center justify-center rounded-xl bg-brand-600 text-white shadow-lg shadow-brand-600/30">
                                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $svc['icon'] }}" /></svg>
                            </span>
                            <h3 class="mt-4 text-2xl font-bold text-white">{{ $svc['title'] }}</h3>
                            <p class="mt-2 max-h-0 overflow-hidden text-sm leading-relaxed text-slate-300 opacity-0 transition-all duration-500 group-hover:max-h-32 group-hover:opacity-100">{{ $svc['summary'] }}</p>
                            <span class="mt-4 inline-flex items-center gap-2 text-sm font-semibold text-brand-500">Learn more <span class="transition group-hover:translate-x-1">→</span></span>
                        </div>
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ===== About teaser ===== --}}
    <section class="overflow-hidden bg-slate-50 py-24">
        <div class="mx-auto grid max-w-7xl items-center gap-16 px-4 sm:px-6 lg:grid-cols-2 lg:px-8">
            <div class="relative" data-reveal>
                <img src="{{ $photo('1586528116311-ad8dd3c8310d', 900, 1000) }}" alt="Parcels sorted in a Delix warehouse" loading="lazy" class="h-[520px] w-4/5 rounded-2xl object-cover shadow-xl">
                <img src="{{ $photo('1566576721346-d4a3b4eaeb55', 600, 600) }}" alt="Courier handing over a parcel" loading="lazy" class="absolute -bottom-10 right-0 h-64 w-64 rounded-2xl border-8 border-slate-50 object-cover shadow-xl">
                <div class="absolute left-6 top-6 rounded-2xl bg-brand-600 p-6 text-white shadow-xl">
                    <p class="text-5xl font-bold">15<span class="text-brand-200">+</span></p>
                    <p class="mt-1 text-sm font-medium">Years moving<br>goods safely</p>
                </div>
            </div>
            <div data-reveal style="--d: 150ms">
                <p class="eyebrow">About Delix</p>
                <h2 class="mt-3 text-4xl font-bold tracking-tight text-ink-900 sm:text-5xl">One partner from first mile to last</h2>
                <p class="mt-6 text-lg leading-relaxed text-slate-600">We move freight across borders and parcels across town. Our own branch network, riders and software mean one tracking number, one point of contact and one payout statement, whatever the route.</p>
                <ul class="mt-8 grid gap-4 sm:grid-cols-2">
                    @foreach (['Real-time event tracking', 'Cash-on-delivery collection', 'Insured, secure handling', 'SMS & email notifications', 'Dedicated account managers', 'Transparent, weight-based pricing'] as $point)
                        <li class="flex items-center gap-3 font-medium text-ink-900">
                            <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-brand-100 text-brand-700"><svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="3" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" /></svg></span>
                            {{ $point }}
                        </li>
                    @endforeach
                </ul>
                <div class="mt-10 flex flex-wrap items-center gap-6">
                    <a href="{{ route('about') }}" class="btn-dark rounded-full px-7 py-3.5">More about us</a>
                    <a href="tel:{{ \App\Models\Setting::get('company_phone') }}" class="flex items-center gap-3">
                        <span class="flex h-12 w-12 items-center justify-center rounded-full bg-white text-brand-600 shadow ring-1 ring-slate-200"><svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 6.75c0 8.284 6.716 15 15 15h2.25a2.25 2.25 0 0 0 2.25-2.25v-1.372c0-.516-.351-.966-.852-1.091l-4.423-1.106c-.44-.11-.902.055-1.173.417l-.97 1.293c-.282.376-.769.542-1.21.38a12.035 12.035 0 0 1-7.143-7.143c-.162-.441.004-.928.38-1.21l1.293-.97c.363-.271.527-.734.417-1.173L6.963 3.102a1.125 1.125 0 0 0-1.091-.852H4.5A2.25 2.25 0 0 0 2.25 4.5v2.25Z" /></svg></span>
                        <span><span class="block text-xs text-slate-500">Call us anytime</span><span class="block font-bold text-ink-900">{{ \App\Models\Setting::get('company_phone') }}</span></span>
                    </a>
                </div>
            </div>
        </div>
    </section>

    {{-- ===== Stats band ===== --}}
    <section class="relative overflow-hidden py-24">
        <img src="{{ $photo('1494412574643-ff11b0a5c1c3', 2000) }}" alt="" loading="lazy" class="absolute inset-0 h-full w-full object-cover">
        <div class="absolute inset-0 bg-ink-950/85"></div>
        <div class="relative mx-auto grid max-w-7xl gap-10 px-4 text-center sm:grid-cols-2 sm:px-6 lg:grid-cols-4 lg:px-8">
            @foreach ([[$stats['delivered'], '+', 'Parcels delivered'], [$stats['merchants'], '+', 'Merchants shipping with us'], [$stats['branches'], '', 'Branches & hubs'], [$stats['rate'], '%', 'Delivery success rate']] as [$n, $suffix, $label])
                <div data-reveal style="--d: {{ $loop->index * 100 }}ms">
                    <p class="text-5xl font-bold text-white lg:text-6xl"><span data-count="{{ $n }}">{{ number_format($n) }}</span><span class="text-brand-500">{{ $suffix }}</span></p>
                    <p class="mt-3 text-sm font-medium uppercase tracking-wider text-slate-400">{{ $label }}</p>
                </div>
            @endforeach
        </div>
    </section>

    {{-- ===== How it works ===== --}}
    <section id="how" class="py-24">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="mx-auto max-w-2xl text-center" data-reveal>
                <p class="eyebrow">How it works</p>
                <h2 class="mt-3 text-4xl font-bold tracking-tight text-ink-900 sm:text-5xl">Shipping made simple</h2>
            </div>
            <div class="relative mt-16 grid gap-10 md:grid-cols-4">
                <div class="absolute left-[12%] right-[12%] top-10 hidden border-t-2 border-dashed border-slate-200 md:block"></div>
                @foreach ([
                    ['Book online', 'Create shipments one by one or upload a spreadsheet from your merchant panel.', 'M12 4.5v15m7.5-7.5h-15'],
                    ['We pick up', 'A rider collects from your door and checks the parcel into the nearest branch.', 'M8.25 18.75a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m3 0h6m-9 0H3.375a1.125 1.125 0 0 1-1.125-1.125V14.25m17.25 4.5a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m3 0h1.125c.621 0 1.129-.504 1.09-1.124a17.902 17.902 0 0 0-3.213-9.193 2.056 2.056 0 0 0-1.58-.86H14.25M16.5 18.75h-2.25m0-11.177v-.958c0-.568-.422-1.048-.987-1.106a48.554 48.554 0 0 0-10.026 0 1.106 1.106 0 0 0-.987 1.106v7.635m12-6.677v6.677m0 4.5v-4.5m0 0h-12'],
                    ['Track every step', 'Each hand-off is logged and your customer gets an SMS or email update.', 'M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1 1 15 0Z'],
                    ['Delivered & paid', 'We collect cash on delivery and pay your balance out on a regular cycle.', 'M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z'],
                ] as [$t, $d, $icon])
                    <div class="relative text-center" data-reveal style="--d: {{ $loop->index * 120 }}ms">
                        <div class="relative mx-auto flex h-20 w-20 items-center justify-center rounded-full bg-white shadow-lg ring-1 ring-slate-100">
                            <svg class="h-8 w-8 text-brand-600" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}" /></svg>
                            <span class="absolute -right-1 -top-1 flex h-7 w-7 items-center justify-center rounded-full bg-ink-900 text-xs font-bold text-white">0{{ $loop->iteration }}</span>
                        </div>
                        <h3 class="mt-6 text-lg font-bold text-ink-900">{{ $t }}</h3>
                        <p class="mt-2 text-sm leading-relaxed text-slate-600">{{ $d }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ===== Platform / live tracking showcase ===== --}}
    <section class="bg-ink-950 py-24 text-white">
        <div class="mx-auto grid max-w-7xl items-center gap-16 px-4 sm:px-6 lg:grid-cols-2 lg:px-8">
            <div data-reveal>
                <p class="eyebrow">For merchants</p>
                <h2 class="mt-3 text-4xl font-bold tracking-tight sm:text-5xl">Your deliveries, live on one dashboard</h2>
                <p class="mt-6 text-lg leading-relaxed text-slate-400">Book parcels, follow every status update as it happens, and see exactly what you're owed. No spreadsheets, no phone calls.</p>
                <div class="mt-10 grid gap-6 sm:grid-cols-2">
                    @foreach ([
                        ['Real-time status', 'Every pickup, transfer and delivery appears the moment it happens.'],
                        ['Bulk upload', 'Import hundreds of orders from a CSV and print labels in one go.'],
                        ['Automatic alerts', 'Customers get SMS and email updates without you lifting a finger.'],
                        ['Clear payouts', 'Statement for every payout, matched parcel by parcel.'],
                    ] as [$t, $d])
                        <div class="rounded-xl border border-white/10 bg-white/5 p-5">
                            <p class="font-semibold">{{ $t }}</p>
                            <p class="mt-1 text-sm text-slate-400">{{ $d }}</p>
                        </div>
                    @endforeach
                </div>
                <a href="{{ route('contact.page') }}" class="btn-primary mt-10 rounded-full px-7 py-3.5">Open a merchant account</a>
            </div>
            <div class="relative" data-reveal style="--d: 150ms">
                <div class="absolute -inset-6 rounded-3xl bg-brand-600/20 blur-2xl"></div>
                <div class="relative rounded-2xl bg-white p-6 text-slate-800 shadow-2xl">
                    <div class="flex items-center justify-between">
                        <div><p class="text-xs text-slate-500">Tracking code</p><p class="font-mono font-bold text-ink-900">DLX261203K7QPA</p></div>
                        <span class="flex items-center gap-1.5 rounded-full bg-indigo-100 px-3 py-1 text-xs font-semibold text-indigo-800"><span class="h-1.5 w-1.5 animate-pulse rounded-full bg-indigo-600"></span>Out for Delivery</span>
                    </div>
                    <div class="mt-6 grid grid-cols-5 gap-1">
                        @foreach (['Booked', 'Picked up', 'In transit', 'Out', 'Delivered'] as $step)
                            <div><div class="h-1.5 rounded-full {{ $loop->index < 4 ? 'bg-brand-600' : 'bg-slate-200' }}"></div><p class="mt-2 text-[11px] {{ $loop->index < 4 ? 'font-semibold text-ink-900' : 'text-slate-400' }}">{{ $step }}</p></div>
                        @endforeach
                    </div>
                    <ol class="mt-6 space-y-5 border-l-2 border-slate-100 pl-5">
                        @foreach ([['Out for Delivery', 'Central Hub · 09:12', 'With rider · Collect $45.00'], ['At Branch', 'Central Hub · Yesterday 18:40', null], ['In Transit', 'Northside · Yesterday 11:05', null], ['Picked Up', 'Northside · Yesterday 08:30', null]] as [$t, $m, $n])
                            <li class="relative">
                                <span class="absolute -left-[27px] top-1 h-3 w-3 rounded-full {{ $loop->first ? 'bg-brand-600 ring-4 ring-brand-100' : 'bg-slate-300' }}"></span>
                                <p class="text-sm font-semibold {{ $loop->first ? 'text-ink-900' : 'text-slate-600' }}">{{ $t }}</p>
                                <p class="text-xs text-slate-500">{{ $m }}</p>
                                @if ($n)<p class="mt-1 text-xs text-slate-600">{{ $n }}</p>@endif
                            </li>
                        @endforeach
                    </ol>
                    <div class="mt-6 flex items-center gap-3 rounded-xl bg-slate-50 p-3 text-xs text-slate-600">
                        <span class="flex h-8 w-8 items-center justify-center rounded-full bg-emerald-100 text-emerald-700">✓</span>
                        SMS sent to customer: “Your parcel is out for delivery today.”
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- ===== Testimonials ===== --}}
    <section class="py-24">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="mx-auto max-w-2xl text-center" data-reveal>
                <p class="eyebrow">Testimonials</p>
                <h2 class="mt-3 text-4xl font-bold tracking-tight text-ink-900 sm:text-5xl">Trusted by growing businesses</h2>
            </div>
            <div class="mt-14 grid gap-6 lg:grid-cols-3">
                @foreach (\App\Support\Site::testimonials() as [$quote, $name, $role, $face])
                    <figure class="flex flex-col rounded-2xl bg-slate-50 p-8 ring-1 ring-slate-100 transition hover:-translate-y-1 hover:shadow-xl" data-reveal style="--d: {{ $loop->index * 100 }}ms">
                        <div class="flex gap-0.5 text-brand-500">@for ($i = 0; $i < 5; $i++)<svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor"><path d="M10.868 2.884c-.321-.772-1.415-.772-1.736 0l-1.83 4.401-4.753.381c-.833.067-1.171 1.107-.536 1.651l3.62 3.102-1.106 4.637c-.194.813.691 1.456 1.405 1.02L10 15.591l4.069 2.485c.713.436 1.598-.207 1.404-1.02l-1.106-4.637 3.62-3.102c.635-.544.297-1.584-.536-1.65l-4.752-.382-1.831-4.401Z" /></svg>@endfor</div>
                        <blockquote class="mt-5 flex-1 text-lg leading-relaxed text-slate-700">“{{ $quote }}”</blockquote>
                        <figcaption class="mt-6 flex items-center gap-3">
                            <img src="{{ $photo($face, 120, 120) }}" alt="" loading="lazy" class="h-12 w-12 rounded-full object-cover">
                            <span><span class="block font-semibold text-ink-900">{{ $name }}</span><span class="block text-sm text-slate-500">{{ $role }}</span></span>
                        </figcaption>
                    </figure>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ===== Pricing + CTA ===== --}}
    <section class="px-4 pb-24 sm:px-6 lg:px-8">
        <div class="relative mx-auto max-w-7xl overflow-hidden rounded-3xl bg-brand-600" data-reveal>
            <img src="{{ $photo('1553413077-190dd305871c', 1600) }}" alt="" loading="lazy" class="absolute inset-0 h-full w-full object-cover opacity-15 mix-blend-multiply">
            <div class="relative grid items-center gap-10 p-10 lg:grid-cols-[1fr_auto] lg:p-16">
                <div>
                    <h2 class="text-4xl font-bold tracking-tight text-white sm:text-5xl">Ready to ship?</h2>
                    <p class="mt-4 max-w-xl text-lg text-brand-100">Courier delivery from <b class="text-white">{{ money($baseCharge) }}</b>, including the first {{ rtrim(rtrim(number_format($includedKg, 1), '0'), '.') }} kg, then {{ money($perKg) }} per extra kg. Freight and warehousing quoted to your load.</p>
                </div>
                <div class="flex flex-wrap gap-3">
                    <a href="{{ route('contact.page') }}" class="btn rounded-full bg-white px-8 py-4 text-base text-brand-700 shadow-lg hover:bg-ink-900 hover:text-white">Get a free quote</a>
                    <a href="{{ route('track') }}" class="btn rounded-full border-2 border-white/60 px-8 py-4 text-base text-white hover:bg-white/10">Track a parcel</a>
                </div>
            </div>
        </div>
    </section>
</x-layouts.public>
