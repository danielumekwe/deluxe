<x-layouts.app title="Bulk import">
    <x-page-header title="Bulk import parcels" subtitle="Upload a CSV to create many parcels at once. Each row becomes a parcel awaiting pickup.">
        <x-slot:actions><a href="{{ route('parcels.import.template') }}" class="btn-secondary">Download template</a></x-slot:actions>
    </x-page-header>

    @if (session('import_errors'))
        <div class="mb-5 rounded-lg bg-rose-50 p-4 text-sm text-rose-800 ring-1 ring-rose-200">
            <ul class="list-disc space-y-0.5 pl-5">@foreach (session('import_errors') as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    <div class="grid gap-6 lg:grid-cols-3">
        <form method="POST" action="{{ route('parcels.import.store') }}" enctype="multipart/form-data" class="card space-y-4 p-6 lg:col-span-1">
            @csrf
            @if ($merchants->isNotEmpty())
                <x-form.select name="merchant_id" label="Merchant" :options="$merchants" placeholder="Select merchant…" required />
            @endif
            <div>
                <label class="label" for="file">CSV file</label>
                <input id="file" type="file" name="file" accept=".csv,text/csv" required class="block w-full text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-2 file:text-sm file:font-semibold file:text-brand-700 hover:file:bg-brand-100">
            </div>
            <button class="btn-primary w-full">Import parcels</button>
            <p class="text-xs text-slate-500">All rows are checked first. If any row has a problem, nothing is imported and the errors are listed.</p>
        </form>
        <div class="card p-6 lg:col-span-2">
            <h2 class="font-semibold text-ink-900">Columns</h2>
            <table class="table mt-3">
                <thead><tr><th>Column</th><th>Required</th><th>Notes</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ([
                        'recipient_name' => [true, ''], 'recipient_phone' => [true, 'Receives SMS updates'], 'recipient_address' => [true, ''],
                        'recipient_email' => [false, 'Receives email updates'], 'recipient_city' => [false, ''],
                        'category' => [false, implode(', ', array_keys(\App\Models\Parcel::CATEGORIES)).' (default package)'],
                        'weight' => [false, 'kg, default 1'], 'cod_amount' => [false, 'Cash to collect, default 0'],
                        'merchant_reference' => [false, 'Your order number'], 'description' => [false, ''],
                    ] as $col => [$req, $note])
                        <tr><td class="font-mono text-xs">{{ $col }}</td><td>{{ $req ? 'Yes' : '—' }}</td><td class="text-slate-500">{{ $note }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</x-layouts.app>
