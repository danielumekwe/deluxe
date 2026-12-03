<?php

namespace App\Http\Controllers;

use App\Enums\ParcelStatus;
use App\Models\Branch;
use App\Models\Inquiry;
use App\Models\Parcel;
use App\Models\Merchant;
use App\Models\Setting;
use App\Support\Site;
use Illuminate\Http\Request;

class PublicController extends Controller
{
    public function home()
    {
        return view('public.home', [
            'branches' => Branch::where('is_active', true)->orderBy('name')->get(),
            'stats' => $this->stats(),
            'baseCharge' => (float) Setting::get('delivery_base_charge'),
            'perKg' => (float) Setting::get('delivery_per_kg'),
            'includedKg' => (float) Setting::get('delivery_included_kg'),
        ]);
    }

    public function about()
    {
        return view('public.about', ['stats' => $this->stats()]);
    }

    public function services()
    {
        return view('public.services', ['services' => Site::services()]);
    }

    public function service(string $slug)
    {
        $services = Site::services();
        abort_unless(isset($services[$slug]), 404);

        return view('public.service', ['slug' => $slug, 'service' => $services[$slug], 'services' => $services]);
    }

    public function contactPage()
    {
        return view('public.contact', ['branches' => Branch::where('is_active', true)->orderBy('name')->get()]);
    }

    /** Headline figures shown on the website. */
    private function stats(): array
    {
        return [
            'delivered' => Parcel::where('status', ParcelStatus::Delivered)->count(),
            'merchants' => Merchant::where('is_active', true)->count(),
            'branches' => Branch::where('is_active', true)->count(),
            'rate' => (function () {
                $done = Parcel::whereIn('status', [ParcelStatus::Delivered, ParcelStatus::Returned])->count();

                return $done ? round(Parcel::where('status', ParcelStatus::Delivered)->count() / $done * 100) : 99;
            })(),
        ];
    }

    public function search(Request $request)
    {
        $code = strtoupper(trim((string) $request->query('code')));

        return $code ? redirect()->route('track.show', $code) : view('public.track', ['parcel' => null, 'code' => null]);
    }

    public function track(string $code)
    {
        $parcel = Parcel::with(['branch', 'events' => fn ($q) => $q->where('is_public', true)])
            ->where('tracking_code', strtoupper($code))
            ->first();

        return view('public.track', ['parcel' => $parcel, 'code' => strtoupper($code)]);
    }

    public function contact(Request $request)
    {
        Inquiry::create($request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'subject' => ['required', 'string', 'max:150'],
            'message' => ['required', 'string', 'max:3000'],
        ]));

        return back()->with('success', 'Thanks! Our team will get back to you shortly.');
    }
}
