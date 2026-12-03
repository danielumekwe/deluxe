@props(['title', 'photo', 'crumb' => null, 'subtitle' => null])
<section class="relative overflow-hidden bg-ink-950 py-24 lg:py-32">
    <img src="{{ \App\Support\Site::photo($photo, 2000, 700) }}" alt="" class="absolute inset-0 h-full w-full object-cover opacity-40">
    <div class="absolute inset-0 bg-gradient-to-r from-ink-950 via-ink-950/80 to-ink-950/30"></div>
    <div class="relative mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <nav class="flex items-center gap-2 text-sm text-slate-400" aria-label="Breadcrumb">
            <a href="{{ route('home') }}" class="hover:text-white">Home</a>
            @if ($crumb)<span>/</span><a href="{{ $crumb[1] }}" class="hover:text-white">{{ $crumb[0] }}</a>@endif
            <span>/</span><span class="text-brand-500">{{ $title }}</span>
        </nav>
        <h1 class="mt-4 text-5xl font-bold tracking-tight text-white lg:text-6xl">{{ $title }}</h1>
        @if ($subtitle)<p class="mt-4 max-w-2xl text-lg text-slate-300">{{ $subtitle }}</p>@endif
    </div>
</section>
