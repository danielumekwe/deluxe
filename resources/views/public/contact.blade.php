<x-layouts.public title="Contact">
    <x-page-banner title="Contact Us" photo="1566576721346-d4a3b4eaeb55" subtitle="Questions, quotes or a merchant account: we reply within one business day." />
    <section class="py-24">
        <div class="mx-auto grid max-w-7xl gap-12 px-4 sm:px-6 lg:grid-cols-5 lg:px-8">
            <div class="space-y-4 lg:col-span-2">
                @foreach ([
                    ['Call us', \App\Models\Setting::get('company_phone'), 'tel:'.\App\Models\Setting::get('company_phone')],
                    ['Email us', \App\Models\Setting::get('company_email'), 'mailto:'.\App\Models\Setting::get('company_email')],
                    ['Head office', \App\Models\Setting::get('company_address'), null],
                ] as [$label, $value, $href])
                    <div class="flex items-center gap-4 rounded-2xl bg-slate-50 p-5 ring-1 ring-slate-100">
                        <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-brand-600 text-lg font-bold text-white">{{ $loop->iteration }}</span>
                        <div><p class="text-sm text-slate-500">{{ $label }}</p>@if ($href)<a href="{{ $href }}" class="font-semibold text-ink-900 hover:text-brand-600">{{ $value }}</a>@else<p class="font-semibold text-ink-900">{{ $value }}</p>@endif</div>
                    </div>
                @endforeach
                <div class="rounded-2xl bg-ink-900 p-6 text-white">
                    <p class="font-semibold">Our branches</p>
                    <ul class="mt-4 space-y-4 text-sm">
                        @foreach ($branches as $b)
                            <li><p class="font-semibold">{{ $b->name }}</p><p class="text-slate-400">{{ $b->address }} · {{ $b->phone }}</p></li>
                        @endforeach
                    </ul>
                </div>
            </div>
            <form method="POST" action="{{ route('contact') }}" class="rounded-2xl bg-white p-8 shadow-xl ring-1 ring-slate-100 lg:col-span-3 lg:p-10">
                @csrf
                <p class="eyebrow">Get in touch</p>
                <h2 class="mt-3 text-3xl font-bold text-ink-900">Request a quote or send a message</h2>
                <div class="mt-8 grid gap-5 sm:grid-cols-2">
                    <x-form.input name="name" label="Your name" required />
                    <x-form.input name="email" type="email" label="Email" required />
                    <x-form.input name="phone" label="Phone (optional)" />
                    <x-form.select name="subject" label="I'm interested in" :options="['Become a merchant' => 'Becoming a merchant', 'Air Freight' => 'Air Freight', 'Sea Freight' => 'Sea Freight', 'Warehousing' => 'Warehousing', 'Land Freight' => 'Land Freight', 'Delivery question' => 'A delivery question', 'Other' => 'Something else']" />
                    <x-form.textarea name="message" label="Message" rows="6" required class="sm:col-span-2" />
                </div>
                <button class="btn-primary mt-6 rounded-full px-8 py-3.5 text-base">Send message</button>
            </form>
        </div>
    </section>
</x-layouts.public>
