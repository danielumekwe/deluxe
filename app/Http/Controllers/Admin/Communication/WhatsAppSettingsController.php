<?php

namespace App\Http\Controllers\Admin\Communication;

use App\Http\Controllers\Controller;
use App\Models\IntegrationAudit;
use App\Support\PhoneNumber;
use App\Support\WhatsApp;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class WhatsAppSettingsController extends Controller
{
    public function edit()
    {
        return view('admin.communication.whatsapp');
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'whatsapp_enabled' => ['boolean'],
            'whatsapp_country_code' => ['required', 'regex:/^\+?[1-9]\d{0,3}$/'],
            'whatsapp_number' => [Rule::requiredIf($request->boolean('whatsapp_enabled')), 'nullable', 'string', 'max:30'],
            'whatsapp_message' => ['nullable', 'string', 'max:500'],
            'whatsapp_tooltip' => ['nullable', 'string', 'max:80'],
            'whatsapp_position' => ['required', Rule::in(array_keys(WhatsApp::POSITIONS))],
            'whatsapp_availability' => ['nullable', 'string', 'max:120'],
        ], ['whatsapp_country_code.regex' => 'Enter a calling code such as 234.']);

        $data['whatsapp_country_code'] = ltrim($data['whatsapp_country_code'], '+');
        if (filled($data['whatsapp_number'] ?? null)) {
            $e164 = PhoneNumber::normalize($data['whatsapp_number'], $data['whatsapp_country_code']);
            if (! $e164) {
                return back()->withErrors(['whatsapp_number' => 'Enter a valid WhatsApp number, e.g. 08031234567 or +2348031234567.'])->withInput();
            }
            $data['whatsapp_number'] = $e164; // store cleaned, international format
        }
        $data['whatsapp_enabled'] = $request->boolean('whatsapp_enabled') ? '1' : '0';
        $data = array_map(fn ($v) => $v ?? '', $data);

        IntegrationAudit::saveSettings('whatsapp', $data);

        return back()->with('success', 'WhatsApp button settings saved.');
    }
}
