<?php

namespace App\Http\Controllers\Admin;

use App\Contracts\SmsGateway;
use App\Enums\ParcelStatus;
use App\Http\Controllers\Controller;
use App\Models\NotificationLog;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SettingController extends Controller
{
    public function edit()
    {
        return view('admin.settings', ['notifyStatuses' => Setting::notifyStatuses()]);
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
            'notify_sms' => ['boolean'],
            'notify_email' => ['boolean'],
            'notify_statuses' => ['array'],
            'notify_statuses.*' => [Rule::enum(ParcelStatus::class)],
            'sms_template' => ['required', 'string', 'max:300'],
        ]);
        $data['notify_statuses'] ??= [];
        $data['notify_sms'] = $data['notify_sms'] ? '1' : '0';
        $data['notify_email'] = $data['notify_email'] ? '1' : '0';

        Setting::set($data);

        return back()->with('success', 'Settings saved.');
    }

    public function testSms(Request $request, SmsGateway $gateway)
    {
        $data = $request->validate(['phone' => ['required', 'string', 'max:30']]);
        $message = Setting::get('company_name').': this is a test message from Delix.';
        $ok = $gateway->send($data['phone'], $message);
        NotificationLog::create(['channel' => 'sms', 'recipient' => $data['phone'], 'message' => $message, 'status' => $ok ? 'sent' : 'failed']);

        return back()->with($ok ? 'success' : 'error', $ok ? 'Test SMS sent to '.$data['phone'].'.' : 'The SMS gateway rejected the message.');
    }

    public function notifications(Request $request)
    {
        return view('admin.notifications', [
            'logs' => NotificationLog::with('parcel')
                ->when(in_array($request->query('channel'), ['sms', 'email'], true), fn ($q) => $q->where('channel', $request->query('channel')))
                ->latest('id')->paginate(40)->withQueryString(),
        ]);
    }
}
