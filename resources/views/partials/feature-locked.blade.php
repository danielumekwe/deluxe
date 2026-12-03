@unless (\App\Licensing\Licensing::current()->allows($feature))
    <div class="mb-6 rounded-lg bg-amber-50 px-4 py-3 text-sm text-amber-800 ring-1 ring-amber-200">
        <strong>Not included in your license.</strong> You can save settings here, but {{ $name }} stays off until your vendor adds it to your plan.
        <a href="{{ route('admin.license') }}" class="font-semibold underline">View license</a>
    </div>
@endunless
