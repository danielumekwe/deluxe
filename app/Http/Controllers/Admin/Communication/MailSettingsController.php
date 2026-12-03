<?php

namespace App\Http\Controllers\Admin\Communication;

use App\Http\Controllers\Controller;
use App\Mail\TemplatedMail;
use App\Models\IntegrationAudit;
use App\Models\Setting;
use App\Services\Communication\MailSettings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Throwable;

class MailSettingsController extends Controller
{
    use Concerns;

    public function edit()
    {
        return view('admin.communication.mail', ['presets' => MailSettings::PRESETS]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'mail_enabled' => ['boolean'],
            'mail_driver' => ['required', Rule::in(array_keys(MailSettings::DRIVERS))],
            'mail_host' => ['nullable', 'required_if:mail_driver,smtp', 'string', 'max:190', 'regex:/^[A-Za-z0-9.-]+$/'],
            'mail_port' => ['nullable', 'required_if:mail_driver,smtp', 'integer', 'between:1,65535'],
            'mail_encryption' => ['required', Rule::in(array_keys(MailSettings::ENCRYPTION))],
            'mail_username' => ['nullable', 'string', 'max:190'],
            'mail_password' => ['nullable', 'string', 'max:500'],
            'mail_from_address' => ['required', 'email', 'max:190'],
            'mail_from_name' => ['nullable', 'string', 'max:100', 'not_regex:/[\r\n]/'],
            'mail_reply_to' => ['nullable', 'email', 'max:190'],
            'mail_timeout' => ['required', 'integer', 'between:5,60'],
        ], ['mail_host.regex' => 'Enter a host name only, e.g. smtp.gmail.com (no http:// or port).']);

        $secrets = $this->secretsFrom(['mail_password' => 'mail_password']);
        unset($data['mail_password']);
        $data['mail_enabled'] = $request->boolean('mail_enabled') ? '1' : '0';

        IntegrationAudit::saveSettings('mail', $data, $secrets);
        MailSettings::apply();

        return back()->with('success', 'Email settings saved.');
    }

    public function testConnection(MailSettings $mail)
    {
        if (! MailSettings::isConfigured()) {
            return back()->with('error', 'Save a sender address and server details first.');
        }
        $result = $mail->testConnection();
        $this->recordTest('mail', $result['ok'], $result['message']);
        IntegrationAudit::record('mail', 'tested_connection', [$result['ok'] ? 'success' : 'failed']);

        return back()->with($result['ok'] ? 'success' : 'error', $result['message']);
    }

    public function sendTest(Request $request)
    {
        $data = $request->validate(['test_email' => ['required', 'email', 'max:190']]);
        if (! MailSettings::isConfigured()) {
            return back()->with('error', 'Save a sender address and server details first.');
        }

        MailSettings::apply();
        $company = Setting::get('company_name');
        try {
            Mail::to($data['test_email'])->send(new TemplatedMail(
                "[{$company}] Test email",
                '<h2>Your email settings work</h2><p>This test was sent from the '.e($company).' dashboard on '.e(now()->format('M j, Y g:i A')).'.</p><p>Parcel notifications will be sent using these settings.</p>',
            ));
            $ok = true;
            $message = "Test email accepted by the mail server for {$data['test_email']}. Check the inbox (and spam folder).";
        } catch (Throwable $e) {
            $ok = false;
            $message = 'Sending failed: '.MailSettings::explain($e);
        }

        $this->recordTest('mail', $ok, $message);
        IntegrationAudit::record('mail', 'sent_test_email', [$ok ? 'success' : 'failed']);

        return back()->with($ok ? 'success' : 'error', $message)->withInput();
    }
}
