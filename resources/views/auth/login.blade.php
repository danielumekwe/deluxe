<x-layouts.public title="Sign in">
    <section class="bg-slate-50 py-16">
        <div class="mx-auto grid max-w-5xl gap-10 px-4 md:grid-cols-2 md:items-center">
            <div>
                <h1 class="text-3xl font-bold tracking-tight text-ink-900">Sign in to your panel</h1>
                <p class="mt-3 text-slate-600">One login for administrators, branch teams, merchants, merchant staff and riders. You land in the panel for your role.</p>
                @if (app()->environment('local'))
                    <div class="mt-6 rounded-xl bg-white p-4 text-sm ring-1 ring-slate-200">
                        <p class="font-semibold text-ink-900">Demo accounts <span class="font-normal text-slate-500">(password: <code>password</code>)</span></p>
                        <ul class="mt-2 space-y-1 text-slate-600">
                            @foreach (['admin@delix.test' => 'Admin', 'manager@delix.test' => 'Branch manager', 'staff@delix.test' => 'Branch staff', 'merchant@delix.test' => 'Merchant', 'merchantstaff@delix.test' => 'Merchant staff', 'rider@delix.test' => 'Rider'] as $email => $role)
                                <li class="flex justify-between gap-4"><span>{{ $role }}</span><button type="button" class="link" onclick="document.getElementById('email').value='{{ $email }}';document.getElementById('password').value='password'">{{ $email }}</button></li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>
            <form method="POST" action="{{ route('login') }}" class="card space-y-4 p-8">
                @csrf
                <x-form.input name="email" type="email" label="Email" required autofocus autocomplete="username" />
                <x-form.input name="password" type="password" label="Password" required autocomplete="current-password" />
                <label class="flex items-center gap-2 text-sm text-slate-600"><input type="checkbox" name="remember" class="rounded border-slate-300 text-brand-600"> Remember me</label>
                <button class="btn-primary w-full">Sign in</button>
            </form>
        </div>
    </section>
</x-layouts.public>
