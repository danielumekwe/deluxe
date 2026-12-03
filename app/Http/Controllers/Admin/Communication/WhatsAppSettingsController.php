<?php

namespace App\Http\Controllers\Admin\Communication;

use App\Http\Controllers\Controller;
use App\Models\IntegrationAudit;
use App\Models\NotificationLog;
use App\Models\Setting;
use App\Models\WhatsAppTemplate;
use App\Services\Communication\WhatsApp\WhatsAppCloud;
use App\Support\PhoneNumber;
use App\Support\WhatsApp;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class WhatsAppSettingsController extends Controller
{
    use Concerns;

    public function edit()
    {
        return view('admin.communication.whatsapp', [
            'templates' => WhatsAppTemplate::orderBy('name')->orderBy('language')->get(),
        ]);
    }

    /** WhatsApp Business Platform (Cloud API) credentials. */
    public function updateApi(Request $request)
    {
        $enabled = $request->boolean('whatsapp_api_enabled');
        $data = $request->validate([
            'whatsapp_api_enabled' => ['boolean'],
            'whatsapp_api_phone_number_id' => [$enabled ? 'required' : 'nullable', 'regex:/^\d{5,25}$/'],
            'whatsapp_api_business_account_id' => ['nullable', 'regex:/^\d{5,25}$/'],
            'whatsapp_api_version' => ['required', 'regex:/^v\d{1,2}\.\d$/'],
            'whatsapp_api_access_token' => ['nullable', 'string', 'max:1000', 'regex:/^[A-Za-z0-9_\-.|]+$/'],
            'whatsapp_api_app_secret' => ['nullable', 'string', 'max:200', 'regex:/^[A-Za-z0-9]+$/'],
            'whatsapp_api_verify_token' => ['nullable', 'string', 'min:12', 'max:200', 'regex:/^[A-Za-z0-9_\-.]+$/'],
        ], [
            'whatsapp_api_phone_number_id.regex' => 'The Phone Number ID is the numeric ID from WhatsApp Manager / API Setup (not the phone number).',
            'whatsapp_api_business_account_id.regex' => 'The WhatsApp Business Account ID is numeric.',
            'whatsapp_api_version.regex' => 'Use the Graph API version format, e.g. v21.0.',
            'whatsapp_api_access_token.regex' => 'The access token contains unexpected characters.',
            'whatsapp_api_verify_token.regex' => 'Use letters, digits, dot, dash or underscore.',
        ]);

        if ($enabled && ! $request->filled('whatsapp_api_access_token') && (! Setting::hasSecret('whatsapp_api_access_token') || $request->boolean('clear_whatsapp_api_access_token'))) {
            return back()->withErrors(['whatsapp_api_access_token' => 'An access token is required to enable WhatsApp.'])->withInput();
        }

        $secrets = $this->secretsFrom([
            'whatsapp_api_access_token' => 'whatsapp_api_access_token',
            'whatsapp_api_app_secret' => 'whatsapp_api_app_secret',
            'whatsapp_api_verify_token' => 'whatsapp_api_verify_token',
        ]);
        foreach (array_keys($secrets) as $key) {
            unset($data[$key]);
        }
        $data['whatsapp_api_enabled'] = $enabled ? '1' : '0';
        $data = array_map(fn ($v) => $v ?? '', $data);

        IntegrationAudit::saveSettings('whatsapp', $data, $secrets);

        return back()->with('success', 'WhatsApp Cloud API settings saved.');
    }

    public function testConnection(WhatsAppCloud $whatsapp)
    {
        $result = $whatsapp->testConnection();
        $this->recordTest('whatsapp_api', $result->ok(), $result->summary);
        IntegrationAudit::record('whatsapp', 'tested_connection', [$result->ok() ? 'success' : 'failed']);

        return back()->with($result->ok() ? 'success' : 'error', $result->summary);
    }

    /** Send one approved template to a number, to prove the setup end to end. */
    public function sendTest(Request $request, WhatsAppCloud $whatsapp)
    {
        $data = $request->validate([
            'test_phone' => ['required', 'string', 'max:30'],
            'test_template_id' => ['required', 'exists:whatsapp_templates,id'],
            'test_parameters' => ['nullable', 'string', 'max:1000'],
        ]);
        $to = WhatsAppCloud::normalize($data['test_phone']);
        if (! $to) {
            return back()->withErrors(['test_phone' => 'Enter a valid phone number, e.g. 08031234567 or +2348031234567.'])->withInput();
        }
        $template = WhatsAppTemplate::findOrFail($data['test_template_id']);
        $values = filled($data['test_parameters'] ?? null) ? array_map('trim', explode('|', $data['test_parameters'])) : [];

        $result = $whatsapp->sendTemplate($to, $template, $values);
        NotificationLog::create([
            'channel' => 'whatsapp', 'event' => 'test', 'recipient' => $to, 'provider' => 'whatsapp',
            'subject' => $template->label(), 'provider_message_id' => $result->messageId, 'status' => $result->status,
            'attempts' => 1, 'error' => $result->ok() ? null : $result->summary, 'response' => $result->summary,
            'sent_at' => $result->ok() ? now() : null,
        ]);

        $message = $result->ok()
            ? "WhatsApp accepted the message for {$to} (ID {$result->messageId}). Delivery is confirmed only when the webhook reports it."
            : 'WhatsApp: '.$result->summary;
        $this->recordTest('whatsapp_api', $result->ok(), $message);
        IntegrationAudit::record('whatsapp', 'sent_test_message', [$template->label(), $result->status]);

        return back()->with($result->ok() ? 'success' : 'error', $message)->withInput();
    }

    public function syncTemplates(WhatsAppCloud $whatsapp)
    {
        $result = $whatsapp->syncTemplates();
        IntegrationAudit::record('whatsapp', 'synced_templates', [$result['ok'] ? 'success' : 'failed']);

        return back()->with($result['ok'] ? 'success' : 'error', $result['message']);
    }

    /** Record a template that exists in WhatsApp Manager (when syncing is not possible). */
    public function storeTemplate(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:512', 'regex:/^[a-z0-9_]+$/'],
            'language' => ['required', 'string', 'max:15', 'regex:/^[a-z]{2,3}(_[A-Z]{2})?$/'],
            'body' => ['nullable', 'string', 'max:1024'],
            'parameter_count' => ['nullable', 'integer', 'between:0,20'],
        ], [
            'name.regex' => 'Template names use lowercase letters, digits and underscores, exactly as in WhatsApp Manager.',
            'language.regex' => 'Use the language code from WhatsApp Manager, e.g. en, en_US or fr.',
        ]);
        $count = filled($data['body'] ?? null) ? count(WhatsAppTemplate::placeholdersIn($data['body'])) : (int) ($data['parameter_count'] ?? 0);

        WhatsAppTemplate::updateOrCreate(['name' => $data['name'], 'language' => $data['language']], [
            'body' => $data['body'] ?? null, 'parameter_count' => $count, 'source' => 'manual',
            // Not verified: WhatsApp rejects the send if the template is not approved there.
            'status' => 'UNKNOWN', 'unsupported_reason' => null,
        ]);
        IntegrationAudit::record('whatsapp', 'added_template', [$data['name'].' ('.$data['language'].')']);

        return back()->with('success', 'Template recorded. It must already be approved in WhatsApp Manager; adding it here does not submit or approve it.');
    }

    public function destroyTemplate(WhatsAppTemplate $whatsappTemplate)
    {
        $whatsappTemplate->delete();
        IntegrationAudit::record('whatsapp', 'removed_template', [$whatsappTemplate->label()]);

        return back()->with('success', 'Template removed from this app (it is not deleted from WhatsApp Manager).');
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
