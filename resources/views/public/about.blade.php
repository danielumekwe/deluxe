@php($photo = fn ($id, $w = 1200, $h = 0) => \App\Support\Site::photo($id, $w, $h))
<x-layouts.public title="About Us">
    <x-page-banner title="About Us" photo="1586528116311-ad8dd3c8310d" subtitle="A logistics company built around one idea: every shipment should be visible, and every payout should add up." />

    <section class="py-24">
        <div class="mx-auto grid max-w-7xl items-center gap-16 px-4 sm:px-6 lg:grid-cols-2 lg:px-8">
            <div data-reveal>
                <p class="eyebrow">Who we are</p>
                <h2 class="mt-3 text-4xl font-bold tracking-tight text-ink-900 sm:text-5xl">Freight forwarder, courier and fulfilment partner</h2>
                <p class="mt-6 text-lg leading-relaxed text-slate-600">Delix started as a same-city courier for online sellers. Today we fly, ship, store and deliver goods for hundreds of businesses, through our own branch network and a team of trained riders.</p>
                <p class="mt-4 leading-relaxed text-slate-600">What hasn't changed is how we work: every hand-off is recorded as it happens, customers are kept informed automatically, and merchants see exactly what they're owed.</p>
                <div class="mt-10 grid grid-cols-2 gap-6 sm:grid-cols-4">
                    @foreach ([[$stats['delivered'], '+', 'Delivered'], [$stats['merchants'], '+', 'Merchants'], [$stats['branches'], '', 'Branches'], [$stats['rate'], '%', 'Success']] as [$n, $suf, $l])
                        <div><p class="text-3xl font-bold text-ink-900"><span data-count="{{ $n }}">{{ number_format($n) }}</span><span class="text-brand-600">{{ $suf }}</span></p><p class="text-sm text-slate-500">{{ $l }}</p></div>
                    @endforeach
                </div>
            </div>
            <div class="relative" data-reveal style="--d: 150ms">
                <img src="{{ $photo('1600880292203-757bb62b4baf', 1000, 800) }}" alt="The Delix team" class="rounded-2xl object-cover shadow-xl">
                <div class="absolute -bottom-8 -left-8 hidden max-w-xs rounded-2xl bg-ink-900 p-6 text-white shadow-xl sm:block">
                    <p class="text-lg font-semibold">“We treat every parcel like it's the only one.”</p>
                    <p class="mt-2 text-sm text-slate-400">The Delix team</p>
                </div>
            </div>
        </div>
    </section>

    <section class="bg-slate-50 py-24">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="mx-auto max-w-2xl text-center" data-reveal>
                <p class="eyebrow">What drives us</p>
                <h2 class="mt-3 text-4xl font-bold tracking-tight text-ink-900">Our mission and values</h2>
            </div>
            <div class="mt-14 grid gap-6 md:grid-cols-3">
                @foreach ([
                    ['Transparency', 'Every status change is logged and visible to the people who need it: merchants, customers and our own team.'],
                    ['Reliability', 'Clear processes at every branch, trained riders, and a delivery success rate we publish openly.'],
                    ['Fairness', 'Simple, weight-based pricing for merchants and clear, per-delivery commission for riders.'],
                ] as [$t, $d])
                    <div class="rounded-2xl bg-white p-8 shadow-sm ring-1 ring-slate-100" data-reveal style="--d: {{ $loop->index * 100 }}ms">
                        <span class="text-5xl font-bold text-brand-200">0{{ $loop->iteration }}</span>
                        <h3 class="mt-4 text-xl font-bold text-ink-900">{{ $t }}</h3>
                        <p class="mt-3 leading-relaxed text-slate-600">{{ $d }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    @include('public._cta')
</x-layouts.public>
