@props(['label', 'value', 'hint' => null, 'tone' => 'slate', 'href' => null])
@php($dot = ['slate' => 'bg-slate-400', 'brand' => 'bg-brand-500', 'green' => 'bg-emerald-500', 'blue' => 'bg-sky-500', 'amber' => 'bg-amber-500', 'rose' => 'bg-rose-500', 'indigo' => 'bg-indigo-500'][$tone] ?? 'bg-slate-400')
@if ($href)<a href="{{ $href }}" class="card block p-5 transition hover:ring-brand-300">@else<div class="card p-5">@endif
    <div class="flex items-center justify-between">
        <p class="text-sm font-medium text-slate-500">{{ $label }}</p>
        <span class="h-2 w-2 rounded-full {{ $dot }}"></span>
    </div>
    <p class="mt-2 text-2xl font-bold tracking-tight text-ink-900">{{ $value }}</p>
    @if ($hint)<p class="mt-1 text-xs text-slate-500">{{ $hint }}</p>@endif
@if ($href)</a>@else</div>@endif
