<section class="px-4 py-24 sm:px-6 lg:px-8">
    <div class="relative mx-auto max-w-7xl overflow-hidden rounded-3xl bg-brand-600" data-reveal>
        <img src="{{ \App\Support\Site::photo('1553413077-190dd305871c', 1600) }}" alt="" loading="lazy" class="absolute inset-0 h-full w-full object-cover opacity-15 mix-blend-multiply">
        <div class="relative flex flex-col gap-8 p-10 lg:flex-row lg:items-center lg:justify-between lg:p-16">
            <div>
                <h2 class="text-4xl font-bold tracking-tight text-white">Let's move something together</h2>
                <p class="mt-3 max-w-xl text-lg text-brand-100">Tell us what you ship and where. We'll reply with a quote within one business day.</p>
            </div>
            <div class="flex flex-wrap gap-3">
                <a href="{{ route('contact.page') }}" class="btn rounded-full bg-white px-8 py-4 text-base text-brand-700 shadow-lg hover:bg-ink-900 hover:text-white">Get a free quote</a>
                <a href="{{ route('track') }}" class="btn rounded-full border-2 border-white/60 px-8 py-4 text-base text-white hover:bg-white/10">Track a parcel</a>
            </div>
        </div>
    </div>
</section>
