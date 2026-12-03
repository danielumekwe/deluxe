@isset($licenseState)
    @if (in_array($licenseState->status, ['grace', 'expired', 'offline'], true))
        <div class="mb-4 rounded-lg px-4 py-3 text-sm ring-1 {{ $licenseState->status === 'grace' ? 'bg-amber-50 text-amber-800 ring-amber-200' : 'bg-rose-50 text-rose-800 ring-rose-200' }}">
            <strong>{{ $licenseState->status === 'grace' ? 'License check overdue.' : 'Read-only mode.' }}</strong> {{ $licenseState->message() }}
            @if (auth()->user()?->isAdmin())<a href="{{ route('admin.license') }}" class="font-semibold underline">License</a>@endif
        </div>
    @endif
@endisset
