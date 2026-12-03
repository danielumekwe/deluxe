<?php

namespace App\Http\Controllers;

use App\Enums\ParcelStatus;
use App\Models\Branch;
use App\Models\Inquiry;
use App\Models\Parcel;
use App\Models\Setting;
use Illuminate\Http\Request;

class PublicController extends Controller
{
    public function home()
    {
        return view('public.home', [
            'branches' => Branch::where('is_active', true)->orderBy('name')->get(),
            'delivered' => Parcel::where('status', ParcelStatus::Delivered)->count(),
            'baseCharge' => (float) Setting::get('delivery_base_charge'),
            'perKg' => (float) Setting::get('delivery_per_kg'),
            'includedKg' => (float) Setting::get('delivery_included_kg'),
        ]);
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

        return redirect(route('home').'#contact')->with('success', 'Thanks! Our team will get back to you shortly.');
    }
}
