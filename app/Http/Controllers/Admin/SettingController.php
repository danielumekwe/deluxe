<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SettingController extends Controller
{
    public function edit()
    {
        return view('admin.settings');
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'company_name' => ['required', 'string', 'max:100'],
            'company_email' => ['required', 'email'],
            'company_phone' => ['nullable', 'string', 'max:30'],
            'company_address' => ['nullable', 'string', 'max:255'],
            'currency_symbol' => ['required', 'string', 'max:5'],
            'delivery_base_charge' => ['required', 'numeric', 'min:0'],
            'delivery_included_kg' => ['required', 'numeric', 'min:0'],
            'delivery_per_kg' => ['required', 'numeric', 'min:0'],
            'rider_commission_type' => ['required', Rule::in(['flat', 'percent'])],
            'rider_commission_value' => ['required', 'numeric', 'min:0'],
            'estimated_delivery_days' => ['required', 'integer', 'between:0,60'],
        ]);

        Setting::set($data);

        return back()->with('success', 'Settings saved.');
    }
}
