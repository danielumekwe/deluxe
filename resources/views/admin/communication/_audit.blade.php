@php($audits = \App\Models\IntegrationAudit::with('user')->where('section', $section)->latest('id')->limit(6)->get())
<section class="card p-5 text-sm">
    <h2 class="font-semibold text-ink-900">Change history</h2>
    <ul class="mt-3 space-y-2">
        @forelse ($audits as $a)
            <li class="text-xs text-slate-600"><span class="font-medium text-slate-800">{{ $a->user?->name ?? 'System' }}</span> {{ str_replace('_', ' ', $a->action) }}{{ $a->changes ? ': '.implode(', ', $a->changes) : '' }} <span class="text-slate-400">· {{ $a->created_at->diffForHumans() }}</span></li>
        @empty
            <li class="text-xs text-slate-500">No changes recorded yet.</li>
        @endforelse
    </ul>
</section>
