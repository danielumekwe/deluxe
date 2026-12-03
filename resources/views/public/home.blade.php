<x-layouts.public>
    {{-- Hero --}}
    <section class="relative overflow-hidden bg-ink-950">
        <div class="absolute inset-0 opacity-30" style="background-image: radial-gradient(circle at 80% 20%, #ea580c 0, transparent 45%), radial-gradient(circle at 10% 90%, #0284c7 0, transparent 40%)"></div>
        <div class="relative mx-auto grid max-w-7xl gap-12 px-4 py-20 sm:px-6 lg:grid-cols-2 lg:items-center lg:px-8 lg:py-28">
            <div>
                <p class="inline-flex rounded-full bg-white/10 px-3 py-1 text-xs font-semibold uppercase tracking-wider text-brand-200">Parcel delivery &amp; courier management</p>
                <h1 class="mt-5 text-4xl font-bold tracking-tight text-white sm:text-5xl">Every parcel, every milestone, every payout. <span class="text-brand-500">Accounted for.</span></h1>
                <p class="mt-5 max-w-xl text-lg text-slate-300">Pickups, transport and doorstep delivery with event-based tracking your customers can follow, and payouts your merchants and riders can trust.</p>
                <form action="{{ route('track') }}" class="mt-8 flex max-w-lg gap-2 rounded-xl bg-white p-2 shadow-xl">
                    <input name="code" required class="flex-1 rounded-lg border-0 px-3 text-sm uppercase tracking-wide focus:ring-0 focus:outline-none" placeholder="Enter tracking code, e.g. DLX…" aria-label="Tracking code">
                    <button class="btn-primary">Track parcel</button>
                </form>
                <div class="mt-8 flex gap-8 text-sm text-slate-400">
                    <div><p class="text-2xl font-bold text-white">{{ number_format($delivered) }}+</p>parcels delivered</div>
                    <div><p class="text-2xl font-bold text-white">{{ $branches->count() }}</p>branches</div>
                    <div><p class="text-2xl font-bold text-white">24/7</p>tracking</div>
                </div>
            </div>
            <div class="hidden lg:block">
                <div class="rounded-2xl bg-white p-6 shadow-2xl">
                    <div class="flex items-center justify-between">
                        <div><p class="text-xs text-slate-500">Tracking code</p><p class="font-mono font-bold text-ink-900">DLX261203K7QPA</p></div>
                        <span class="rounded-full bg-indigo-100 px-2.5 py-0.5 text-xs font-semibold text-indigo-800">Out for Delivery</span>
                    </div>
                    <ol class="mt-6 space-y-5 border-l-2 border-slate-100 pl-5">
                        @foreach ([['Out for Delivery', 'Central Hub · 09:12', true], ['At Branch', 'Central Hub · Yesterday 18:40', false], ['In Transit', 'Northside · Yesterday 11:05', false], ['Picked Up', 'Northside · Yesterday 08:30', false]] as [$t, $m, $now])
                            <li class="relative">
                                <span class="absolute -left-[27px] top-1 h-3 w-3 rounded-full {{ $now ? 'bg-brand-600 ring-4 ring-brand-100' : 'bg-slate-300' }}"></span>
                                <p class="text-sm font-semibold {{ $now ? 'text-ink-900' : 'text-slate-600' }}">{{ $t }}</p>
                                <p class="text-xs text-slate-500">{{ $m }}</p>
                            </li>
                        @endforeach
                    </ol>
                </div>
            </div>
        </div>
    </section>

    {{-- Services --}}
    <section id="services" class="py-20">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="max-w-2xl">
                <p class="text-sm font-semibold uppercase tracking-wider text-brand-600">Services</p>
                <h2 class="mt-2 text-3xl font-bold tracking-tight text-ink-900">Built for merchants who ship every day</h2>
            </div>
            <div class="mt-12 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ([
                    ['Doorstep pickup', 'We collect from your store or warehouse on schedule, so your team never queues at a counter.'],
                    ['Same-city delivery', 'Riders from your nearest branch deliver across the city, with every hand-off logged.'],
                    ['Cash on delivery', 'We collect payment at the door and settle the balance to your bank or mobile wallet.'],
                    ['Event-based tracking', 'Every milestone (pickup, branch arrival, transit, delivery) is recorded and visible to your customer.'],
                    ['SMS & email alerts', 'Recipients get notified automatically as their parcel moves, cutting "where is my order?" calls.'],
                    ['Bulk uploads', 'Import hundreds of orders from a spreadsheet and print labels in minutes.'],
                ] as [$title, $text])
                    <div class="rounded-xl border border-slate-200 p-6 transition hover:border-brand-200 hover:shadow-md">
                        <span class="flex h-10 w-10 items-center justify-center rounded-lg bg-brand-50 text-brand-600">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" /></svg>
                        </span>
                        <h3 class="mt-4 font-semibold text-ink-900">{{ $title }}</h3>
                        <p class="mt-2 text-sm text-slate-600">{{ $text }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- How it works --}}
    <section id="how" class="bg-slate-50 py-20">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <p class="text-sm font-semibold uppercase tracking-wider text-brand-600">How it works</p>
            <h2 class="mt-2 text-3xl font-bold tracking-tight text-ink-900">From your shelf to their door in four steps</h2>
            <div class="mt-12 grid gap-8 md:grid-cols-4">
                @foreach (['Create parcels' => 'Add orders one by one or import a CSV from your merchant panel.', 'We pick up' => 'A rider collects your parcels and checks them into the branch.', 'We deliver' => 'Parcels move through our network; each event updates tracking.', 'You get paid' => 'Collected cash, minus delivery fees, is paid out on a regular cycle.'] as $title => $text)
                    <div>
                        <span class="flex h-10 w-10 items-center justify-center rounded-full bg-ink-900 text-sm font-bold text-white">{{ $loop->iteration }}</span>
                        <h3 class="mt-4 font-semibold text-ink-900">{{ $title }}</h3>
                        <p class="mt-2 text-sm text-slate-600">{{ $text }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Pricing --}}
    <section id="pricing" class="py-20">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="grid gap-10 lg:grid-cols-2 lg:items-center">
                <div>
                    <p class="text-sm font-semibold uppercase tracking-wider text-brand-600">Pricing</p>
                    <h2 class="mt-2 text-3xl font-bold tracking-tight text-ink-900">Simple, weight-based rates</h2>
                    <p class="mt-4 text-slate-600">No setup fee and no monthly subscription. High-volume merchants can ask for a custom rate.</p>
                </div>
                <div class="card p-8">
                    <p class="text-sm text-slate-500">Standard delivery from</p>
                    <p class="mt-1 text-4xl font-bold text-ink-900">{{ money($baseCharge) }}</p>
                    <ul class="mt-6 space-y-2 text-sm text-slate-600">
                        <li>✓ Includes the first {{ rtrim(rtrim(number_format($includedKg, 1), '0'), '.') }} kg</li>
                        <li>✓ {{ money($perKg) }} for each extra kg</li>
                        <li>✓ Cash-on-delivery collection included</li>
                        <li>✓ SMS &amp; email tracking updates included</li>
                    </ul>
                    <a href="#contact" class="btn-primary mt-6 w-full">Become a merchant</a>
                </div>
            </div>
        </div>
    </section>

    {{-- Branches + contact --}}
    <section id="contact" class="bg-slate-50 py-20">
        <div class="mx-auto grid max-w-7xl gap-12 px-4 sm:px-6 lg:grid-cols-2 lg:px-8">
            <div>
                <p class="text-sm font-semibold uppercase tracking-wider text-brand-600">Contact</p>
                <h2 class="mt-2 text-3xl font-bold tracking-tight text-ink-900">Talk to us</h2>
                <p class="mt-4 text-slate-600">Questions about a delivery, or ready to start shipping? Send a message and our team will reply within one business day.</p>
                <div class="mt-8 space-y-4">
                    @foreach ($branches as $branch)
                        <div class="rounded-xl bg-white p-4 ring-1 ring-slate-200">
                            <p class="font-semibold text-ink-900">{{ $branch->name }}</p>
                            <p class="text-sm text-slate-600">{{ $branch->address }} · {{ $branch->phone }}</p>
                        </div>
                    @endforeach
                </div>
            </div>
            <form method="POST" action="{{ route('contact') }}" class="card grid gap-4 p-8 sm:grid-cols-2">
                @csrf
                <x-form.input name="name" label="Name" required />
                <x-form.input name="email" type="email" label="Email" required />
                <x-form.input name="phone" label="Phone (optional)" />
                <x-form.select name="subject" label="Subject" :options="['Become a merchant' => 'Become a merchant', 'Delivery question' => 'Delivery question', 'Pricing' => 'Pricing', 'Other' => 'Other']" />
                <x-form.textarea name="message" label="Message" rows="5" required class="sm:col-span-2" />
                <button class="btn-primary sm:col-span-2">Send message</button>
            </form>
        </div>
    </section>
</x-layouts.public>
