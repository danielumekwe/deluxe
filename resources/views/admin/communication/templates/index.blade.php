<x-layouts.app title="Notification Templates">
    <x-page-header title="Notification templates" subtitle="Which parcel events send email and SMS, to whom, and with what wording. WhatsApp is not an automated channel." />

    <div class="mb-6 grid gap-3 sm:grid-cols-2">
        @foreach ([['Email', \App\Services\Communication\MailSettings::enabled(), 'admin.comm.mail.edit'], ['SMS', \App\Services\Communication\Sms\SmsManager::enabled(), 'admin.comm.sms.edit']] as [$name, $on, $route])
            <div class="flex items-center justify-between rounded-xl p-4 text-sm ring-1 {{ $on ? 'bg-emerald-50 ring-emerald-200' : 'bg-amber-50 ring-amber-200' }}">
                <span><strong>{{ $name }}</strong> sending is {{ $on ? 'active' : 'off or not configured, so no '.strtolower($name).' is sent' }}.</span>
                <a href="{{ route($route) }}" class="font-semibold text-ink-900 underline">{{ $name }} settings</a>
            </div>
        @endforeach
    </div>

    <div class="card overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-100 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                <tr><th class="px-4 py-3">Event</th><th class="px-4 py-3">Sent to</th><th class="px-4 py-3 text-center">Email</th><th class="px-4 py-3 text-center">SMS</th><th class="px-4 py-3"></th></tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($templates as $t)
                    <tr>
                        <td class="px-4 py-3"><p class="font-medium text-ink-900">{{ $t->label() }}</p><p class="text-xs text-slate-500">{{ $t->when() }}</p></td>
                        <td class="px-4 py-3 text-slate-600">{{ \App\Services\Communication\Notifications\NotificationEvents::RECIPIENTS[$t->recipients] ?? $t->recipients }}</td>
                        @foreach (['email', 'sms'] as $ch)
                            <td class="px-4 py-3 text-center">
                                <form method="POST" action="{{ route('admin.comm.templates.toggle', $t) }}">
                                    @csrf @method('PATCH')<input type="hidden" name="channel" value="{{ $ch }}">
                                    <button class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $t->{$ch.'_enabled'} ? 'bg-emerald-100 text-emerald-800 hover:bg-emerald-200' : 'bg-slate-100 text-slate-500 hover:bg-slate-200' }}" title="Click to turn {{ $t->{$ch.'_enabled'} ? 'off' : 'on' }}">{{ $t->{$ch.'_enabled'} ? 'On' : 'Off' }}</button>
                                </form>
                            </td>
                        @endforeach
                        <td class="px-4 py-3 text-right"><a href="{{ route('admin.comm.templates.edit', $t) }}" class="font-semibold text-brand-700 hover:underline">Edit</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <p class="mt-3 text-xs text-slate-500">Messages are queued and sent in the background, so status updates are never delayed. Each event is sent once per recipient and channel.</p>
</x-layouts.app>
