<x-layouts.public :title="$service['title']">
    <x-page-banner :title="$service['title']" :photo="$service['photo']" :crumb="['Services', route('services')]" :subtitle="$service['summary']" />
    <section class="py-24">
        <div class="mx-auto grid max-w-7xl gap-12 px-4 sm:px-6 lg:grid-cols-3 lg:px-8">
            <aside class="space-y-6 lg:order-last">
                <nav class="overflow-hidden rounded-2xl bg-slate-50 ring-1 ring-slate-100" aria-label="Services">
                    <p class="px-6 pt-6 text-lg font-bold text-ink-900">All services</p>
                    <ul class="p-3">
                        @foreach ($services as $s => $svc)
                            <li><a href="{{ route('services.show', $s) }}" class="flex items-center justify-between rounded-xl px-4 py-3.5 font-semibold transition {{ $s === $slug ? 'bg-brand-600 text-white' : 'text-ink-900 hover:bg-white' }}">{{ $svc['title'] }} <span>→</span></a></li>
                        @endforeach
                    </ul>
                </nav>
                <div class="rounded-2xl bg-ink-900 p-8 text-white">
                    <p class="text-xl font-bold">Need a quote?</p>
                    <p class="mt-2 text-sm text-slate-400">Tell us about your shipment and we'll get back within one business day.</p>
                    <a href="{{ route('contact.page') }}" class="btn-primary mt-5 w-full rounded-full">Request a quote</a>
                    <p class="mt-5 text-sm text-slate-400">Or call <a href="tel:{{ \App\Models\Setting::get('company_phone') }}" class="font-semibold text-white">{{ \App\Models\Setting::get('company_phone') }}</a></p>
                </div>
            </aside>
            <div class="lg:col-span-2">
                <img src="{{ \App\Support\Site::photo($service['photo'], 1400, 700) }}" alt="{{ $service['title'] }}" class="h-[420px] w-full rounded-2xl object-cover" data-reveal>
                <h2 class="mt-10 text-3xl font-bold tracking-tight text-ink-900">{{ $service['title'] }} with Delix</h2>
                <p class="mt-5 text-lg leading-relaxed text-slate-600">{{ $service['intro'] }}</p>
                <div class="mt-10 grid gap-4 sm:grid-cols-2">
                    @foreach ($service['features'] as $f)
                        <div class="flex items-start gap-3 rounded-xl bg-slate-50 p-5 ring-1 ring-slate-100">
                            <span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-brand-600 text-white"><svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="3" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" /></svg></span>
                            <span class="font-medium text-ink-900">{{ $f }}</span>
                        </div>
                    @endforeach
                </div>
                <div class="mt-10 flex items-center gap-6 rounded-2xl border-l-4 border-brand-600 bg-brand-50 p-6">
                    <p class="text-4xl font-bold text-brand-700">{{ $service['stats'][0] }}</p>
                    <p class="text-slate-700">{{ ucfirst($service['stats'][1]) }}, with real-time status updates at every milestone.</p>
                </div>
            </div>
        </div>
    </section>
</x-layouts.public>
