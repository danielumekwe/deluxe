<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Shipping labels</title>
    @vite(['resources/css/app.css'])
    <style>@page { size: A4; margin: 10mm; } .label-card { break-inside: avoid; }</style>
</head>
<body class="bg-slate-100 p-6 font-sans text-slate-900 print:bg-white print:p-0">
    <div class="no-print mx-auto mb-4 flex max-w-4xl items-center justify-between">
        <p class="text-sm text-slate-600">{{ $parcels->count() }} label(s)</p>
        <button onclick="window.print()" class="btn-primary">Print</button>
    </div>
    <div class="mx-auto grid max-w-4xl gap-4 sm:grid-cols-2 print:grid-cols-2">
        @foreach ($parcels as $parcel)
            <div class="label-card rounded-lg border-2 border-dashed border-slate-400 bg-white p-5">
                <div class="flex items-center justify-between border-b border-slate-200 pb-3">
                    <div class="flex items-center gap-2"><x-logo class="h-7 w-7" /><span class="font-bold">{{ \App\Models\Setting::get('company_name') }}</span></div>
                    <span class="rounded bg-slate-900 px-2 py-0.5 text-xs font-bold text-white">{{ $parcel->branch?->code }}</span>
                </div>
                <p class="mt-3 text-center font-mono text-2xl font-bold tracking-widest">{{ $parcel->tracking_code }}</p>
                <div class="mt-2 flex h-10 items-stretch justify-center gap-px" aria-hidden="true">
                    @foreach (str_split(md5($parcel->tracking_code).sha1($parcel->tracking_code)) as $ch)
                        <span class="bg-black" style="width: {{ (hexdec($ch) % 3) + 1 }}px"></span><span style="width: {{ (hexdec($ch) % 2) + 1 }}px"></span>
                    @endforeach
                </div>
                <div class="mt-4 grid grid-cols-2 gap-3 text-xs">
                    <div><p class="font-semibold uppercase text-slate-500">To</p><p class="text-sm font-bold">{{ $parcel->recipient_name }}</p><p>{{ $parcel->recipient_phone }}</p><p>{{ $parcel->recipient_address }}, {{ $parcel->recipient_city }}</p></div>
                    <div><p class="font-semibold uppercase text-slate-500">From</p><p class="text-sm font-bold">{{ $parcel->merchant->business_name }}</p><p>{{ $parcel->merchant->phone }}</p>@if ($parcel->merchant_reference)<p>Ref: {{ $parcel->merchant_reference }}</p>@endif</div>
                </div>
                <div class="mt-4 flex items-center justify-between rounded bg-slate-100 px-3 py-2 text-sm">
                    <span>{{ $parcel->weight }} kg · {{ \App\Models\Parcel::CATEGORIES[$parcel->category] ?? '' }}</span>
                    <span class="font-bold">COD {{ money($parcel->cod_amount) }}</span>
                </div>
            </div>
        @endforeach
    </div>
</body>
</html>
