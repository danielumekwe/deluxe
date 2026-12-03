<x-layouts.public title="Track parcel">
    <section class="bg-slate-50 py-14">
        <div class="mx-auto max-w-3xl px-4">
            <h1 class="text-3xl font-bold tracking-tight text-ink-900">Track your parcel</h1>
            <form action="{{ route('track') }}" class="mt-6 flex gap-2">
                <input name="code" value="{{ $code }}" required class="input uppercase tracking-wide" placeholder="Enter tracking code" aria-label="Tracking code">
                <button class="btn-primary">Track</button>
            </form>

            @if ($code && ! $parcel)
                <div class="card mt-8 p-8 text-center">
                    <p class="font-semibold text-ink-900">No parcel found for “{{ $code }}”</p>
                    <p class="mt-1 text-sm text-slate-500">Check the code on your SMS or receipt and try again.</p>
                </div>
            @elseif ($parcel)
                @php($steps = [\App\Enums\ParcelStatus::Pending, \App\Enums\ParcelStatus::PickedUp, \App\Enums\ParcelStatus::InTransit, \App\Enums\ParcelStatus::OutForDelivery, \App\Enums\ParcelStatus::Delivered])
                @php($reached = $parcel->events->pluck('status')->map->value->push($parcel->status->value)->unique())
                <div class="card mt-8 overflow-hidden">
                    <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-100 p-6">
                        <div>
                            <p class="text-xs uppercase tracking-wider text-slate-500">Tracking code</p>
                            <p class="font-mono text-lg font-bold text-ink-900">{{ $parcel->tracking_code }}</p>
                        </div>
                        <x-status-badge :status="$parcel->status" class="text-sm" />
                    </div>

                    @unless (in_array($parcel->status, [\App\Enums\ParcelStatus::Cancelled, \App\Enums\ParcelStatus::Returned]))
                        <div class="grid grid-cols-5 gap-1 px-6 pt-6">
                            @foreach ($steps as $step)
                                @php($done = $reached->contains($step->value) || ($step === \App\Enums\ParcelStatus::InTransit && $reached->intersect(['at_branch', 'in_transit'])->isNotEmpty()))
                                <div>
                                    <div class="h-1.5 rounded-full {{ $done ? 'bg-brand-600' : 'bg-slate-200' }}"></div>
                                    <p class="mt-2 text-[11px] font-medium {{ $done ? 'text-ink-900' : 'text-slate-400' }}">{{ $step === \App\Enums\ParcelStatus::Pending ? 'Order placed' : $step->label() }}</p>
                                </div>
                            @endforeach
                        </div>
                    @endunless

                    <dl class="grid gap-4 p-6 text-sm sm:grid-cols-3">
                        <div><dt class="text-slate-500">Recipient</dt><dd class="font-medium">{{ str($parcel->recipient_name)->before(' ') }} {{ str(str($parcel->recipient_name)->after(' '))->substr(0, 1) }}.</dd></div>
                        <div><dt class="text-slate-500">Destination</dt><dd class="font-medium">{{ $parcel->recipient_city ?: '—' }}</dd></div>
                        <div><dt class="text-slate-500">{{ $parcel->delivered_at ? 'Delivered' : 'Last update' }}</dt><dd class="font-medium">{{ ($parcel->delivered_at ?? $parcel->updated_at)->format('M j, Y g:i A') }}</dd></div>
                    </dl>

                    <div class="border-t border-slate-100 p-6">
                        <h2 class="font-semibold text-ink-900">Shipment history</h2>
                        <ol class="mt-5 space-y-6 border-l-2 border-slate-100 pl-6">
                            @foreach ($parcel->events as $event)
                                <li class="relative">
                                    <span class="absolute -left-[31px] top-1 h-3.5 w-3.5 rounded-full {{ $loop->first ? 'bg-brand-600 ring-4 ring-brand-100' : 'bg-slate-300' }}"></span>
                                    <p class="text-sm font-semibold {{ $loop->first ? 'text-ink-900' : 'text-slate-700' }}">{{ $event->title }}</p>
                                    <p class="text-xs text-slate-500">{{ $event->created_at->format('D, M j · g:i A') }}@if ($event->location) · {{ $event->location }}@endif</p>
                                    @if ($event->note)<p class="mt-1 text-sm text-slate-600">{{ $event->note }}</p>@endif
                                </li>
                            @endforeach
                        </ol>
                    </div>
                </div>
            @endif
        </div>
    </section>
</x-layouts.public>
