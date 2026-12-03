<x-layouts.public title="Services">
    <x-page-banner title="Our Services" photo="1494412574643-ff11b0a5c1c3" subtitle="Air, sea and land freight plus warehousing, all tracked on one platform." />
    <section class="py-24">
        <div class="mx-auto grid max-w-7xl gap-8 px-4 sm:px-6 md:grid-cols-2 lg:px-8">
            @foreach ($services as $slug => $svc)
                <a href="{{ route('services.show', $slug) }}" class="group overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-slate-100 transition hover:-translate-y-1 hover:shadow-xl" data-reveal style="--d: {{ ($loop->index % 2) * 100 }}ms">
                    <div class="relative h-64 overflow-hidden">
                        <img src="{{ \App\Support\Site::photo($svc['photo'], 900, 500) }}" alt="{{ $svc['title'] }}" loading="lazy" class="h-full w-full object-cover transition duration-700 group-hover:scale-110">
                        <span class="absolute bottom-0 left-8 flex h-14 w-14 translate-y-1/2 items-center justify-center rounded-xl bg-brand-600 text-white shadow-lg">
                            <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $svc['icon'] }}" /></svg>
                        </span>
                    </div>
                    <div class="p-8 pt-12">
                        <h2 class="text-2xl font-bold text-ink-900 group-hover:text-brand-600">{{ $svc['title'] }}</h2>
                        <p class="mt-3 leading-relaxed text-slate-600">{{ $svc['summary'] }}</p>
                        <span class="mt-5 inline-flex items-center gap-2 font-semibold text-brand-600">Learn more <span class="transition group-hover:translate-x-1">→</span></span>
                    </div>
                </a>
            @endforeach
        </div>
    </section>
    @include('public._cta')
</x-layouts.public>
