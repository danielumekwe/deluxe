<!DOCTYPE html>
<html lang="en" class="h-full bg-slate-50">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $step === 'license' && $state->licensed() ? 'License' : 'Install' }} · Delix</title>
    @vite(['resources/css/app.css'])
</head>
<body class="flex min-h-full items-center justify-center p-4 font-sans text-slate-800 antialiased">
<div class="w-full max-w-lg">
    <div class="mb-6 flex items-center justify-center gap-2.5">
        <x-logo class="h-9 w-9" /><span class="text-xl font-bold tracking-tight text-ink-900">Delix</span>
    </div>

    @php($steps = ['database' => 'Database', 'license' => 'Installation code', 'admin' => 'Administrator'])
    @unless ($step === 'license' && $state->licensed())
    <ol class="mb-6 flex justify-center gap-2 text-xs font-medium">
        @foreach ($steps as $k => $label)
            @php($done = array_search($k, array_keys($steps)) < array_search($step, array_keys($steps)))
            <li class="rounded-full px-3 py-1 {{ $k === $step ? 'bg-brand-600 text-white' : ($done ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-500') }}">{{ $loop->iteration }}. {{ $label }}</li>
        @endforeach
    </ol>
    @endunless

    @if (session('success'))<div class="mb-4 rounded-lg bg-emerald-50 px-4 py-3 text-sm text-emerald-800 ring-1 ring-emerald-200">{{ session('success') }}</div>@endif
    @if (session('error'))<div class="mb-4 rounded-lg bg-rose-50 px-4 py-3 text-sm text-rose-800 ring-1 ring-rose-200">{{ session('error') }}</div>@endif

    <div class="card p-8">
    @if ($step === 'database')
        <h1 class="text-xl font-bold text-ink-900">Prepare the database</h1>
        <p class="mt-2 text-sm text-slate-600">Delix will create its tables in the database set in your <code>.env</code> file. This takes a few seconds and only happens once.</p>
        <form method="POST" action="{{ route('install.database') }}" class="mt-6">@csrf<button class="btn-primary w-full">Create tables</button></form>

    @elseif ($step === 'license')
        @if ($state->status === 'locked')
            <h1 class="text-xl font-bold text-ink-900">This site is locked</h1>
            <p class="mt-2 text-sm text-slate-600">{{ $state->message() }}</p>
            <p class="mt-2 text-sm text-slate-500">Your data is safe and nothing has been deleted.</p>
            <form method="POST" action="{{ route('install.check') }}" class="mt-4">@csrf<button class="btn-secondary w-full">Check license again</button></form>
            <p class="mt-6 border-t border-slate-100 pt-6 text-sm font-medium text-ink-900">Have a new installation code?</p>
        @else
            <h1 class="text-xl font-bold text-ink-900">Activate Delix</h1>
            <p class="mt-2 text-sm text-slate-600">{{ $state->message() }}</p>
        @endif
        <form method="POST" action="{{ route('install.activate') }}" class="mt-4 space-y-4">@csrf
            <x-form.input name="license_key" label="Installation code" placeholder="DLX-XXXXX-XXXXX-XXXXX-XXXXX" required autocomplete="off" spellcheck="false" style="text-transform:uppercase;font-family:ui-monospace,monospace" />
            <p class="text-xs text-slate-500">This code will be locked to <strong class="text-slate-700">{{ $host }}</strong>. One code works on one domain; to move later, deactivate it from the License page first.</p>
            <button class="btn-primary w-full">Activate</button>
        </form>

    @else
        <h1 class="text-xl font-bold text-ink-900">Create the administrator</h1>
        <p class="mt-2 text-sm text-slate-600">License active{{ $state->get('client') ? ' for '.$state->get('client') : '' }}. Set up your company and the first admin account.</p>
        <form method="POST" action="{{ route('install.admin') }}" class="mt-6 space-y-4">@csrf
            <x-form.input name="company_name" label="Company name" required />
            <x-form.input name="name" label="Your name" required autocomplete="name" />
            <x-form.input name="email" type="email" label="Email (your login)" required autocomplete="username" />
            <x-form.input name="password" type="password" label="Password" required autocomplete="new-password" hint="At least 10 characters." />
            <x-form.input name="password_confirmation" type="password" label="Confirm password" required autocomplete="new-password" />
            <button class="btn-primary w-full">Finish installation</button>
        </form>
    @endif
    </div>
    <p class="mt-6 text-center text-xs text-slate-400">Delix {{ \App\Licensing\Licensing::VERSION }}</p>
</div>
</body>
</html>
