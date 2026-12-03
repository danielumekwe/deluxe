<?php

namespace App\Http\Controllers\Admin\Communication;

use App\Http\Controllers\Controller;
use App\Models\IntegrationAudit;
use App\Models\NotificationLog;
use App\Models\Setting;
use App\Services\Communication\Sms\Providers\CustomHttpProvider;
use App\Services\Communication\Sms\SmsManager;
use App\Support\SafeUrl;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SmsSettingsController extends Controller
{
    use Concerns;

    public function edit()
    {
        return view('admin.communication.sms', ['providers' => SmsManager::PROVIDERS]);
    }

    public function update(Request $request)
    {
        $provider = $request->validate(['sms_provider' => ['required', Rule::in(array_keys(SmsManager::PROVIDERS))]])['sms_provider'];
        $enabled = $request->boolean('sms_enabled');

        $rules = [
            'sms_enabled' => ['boolean'],
            'sms_default_country_code' => ['required', 'regex:/^\+?[1-9]\d{0,3}$/'],
            'sms_timeout' => ['required', 'integer', 'between:5,60'],
        ];
        $plain = [];
        $secrets = [];
        foreach (SmsManager::PROVIDERS[$provider]['fields'] as [$field, $label, $type, $required]) {
            $input = "sms_{$provider}_{$field}";
            $rule = [$required && $enabled && $type !== 'secret' ? 'required' : 'nullable', 'string', $type === 'textarea' ? 'max:3000' : 'max:500'];
            if ($type === 'url') {
                $rule[] = 'url:http,https';
            }
            if (str_starts_with($type, 'select:')) {
                $rule[] = Rule::in(array_keys($this->options($type)));
            }
            if ($field === 'sender_id' || $field === 'from') {
                $rule[] = 'regex:/^(\+?\d{3,15}|[A-Za-z0-9][A-Za-z0-9 .\-]{0,10})$/';
            }
            $rules[$input] = $rule;
            if ($type === 'secret') {
                $secrets[$input] = $input;
            } else {
                $plain[] = $input;
            }
        }

        $data = $request->validate($rules, [
            'regex' => 'Use up to 11 letters/digits for a sender ID, or a phone number.',
            'sms_default_country_code.regex' => 'Enter a calling code such as 234 or +234.',
        ]);

        // Secrets: required when enabled and nothing is saved yet.
        if ($enabled) {
            foreach (SmsManager::PROVIDERS[$provider]['fields'] as [$field, $label, $type, $required]) {
                $key = "sms_{$provider}_{$field}";
                if ($type === 'secret' && $required && ! $request->filled($key) && (! Setting::hasSecret($key) || $request->boolean('clear_'.$key))) {
                    return back()->withErrors([$key => "{$label} is required."])->withInput();
                }
            }
        }

        if ($provider === 'custom') {
            $this->validateCustom($request);
        }

        $values = ['sms_provider' => $provider, 'sms_enabled' => $enabled ? '1' : '0',
            'sms_default_country_code' => ltrim($data['sms_default_country_code'], '+'), 'sms_timeout' => $data['sms_timeout']];
        foreach ($plain as $key) {
            $values[$key] = trim((string) ($data[$key] ?? ''));
        }

        IntegrationAudit::saveSettings('sms', $values, $this->secretsFrom($secrets));

        return back()->with('success', SmsManager::PROVIDERS[$provider]['label'].' settings saved.'.($enabled && ! SmsManager::isConfigured() ? ' SMS stays inactive until all required fields are filled.' : ''));
    }

    public function testConnection(SmsManager $sms)
    {
        $result = $sms->testConnection();
        $this->recordTest('sms', $result->ok(), $result->summary);
        IntegrationAudit::record('sms', 'tested_connection', [Setting::get('sms_provider'), $result->ok() ? 'success' : 'failed']);

        return back()->with($result->ok() ? 'success' : 'error', $result->summary);
    }

    public function sendTest(Request $request, SmsManager $sms)
    {
        $data = $request->validate(['test_phone' => ['required', 'string', 'max:30']]);
        $to = SmsManager::normalize($data['test_phone']);
        if (! $to) {
            return back()->withErrors(['test_phone' => 'Enter a valid phone number, e.g. 08031234567 or +2348031234567.'])->withInput();
        }

        $message = Setting::get('company_name').': test message from your SMS settings. Sent '.now()->format('M j, g:i A').'.';
        $result = $sms->send($to, $message);
        $label = SmsManager::PROVIDERS[Setting::get('sms_provider')]['label'];

        NotificationLog::create([
            'channel' => 'sms', 'event' => 'test', 'recipient' => $to, 'provider' => Setting::get('sms_provider'),
            'provider_message_id' => $result->messageId, 'status' => $result->status, 'attempts' => 1,
            'error' => $result->ok() ? null : $result->summary, 'response' => $result->summary,
            'sent_at' => $result->ok() ? now() : null,
        ]);

        $message = $result->ok()
            ? "{$label} accepted the message for {$to}".($result->messageId ? " (ID {$result->messageId})" : '').'. Accepted is not the same as delivered: check the handset.'
            : "{$label}: {$result->summary}";
        $this->recordTest('sms', $result->ok(), $message);
        IntegrationAudit::record('sms', 'sent_test_sms', [Setting::get('sms_provider'), $result->status]);

        return back()->with($result->ok() ? 'success' : 'error', $message)->withInput();
    }

    /** @return array<string,string> */
    public static function options(string $type): array
    {
        $out = [];
        foreach (explode('|', substr($type, 7)) as $pair) {
            [$k, $v] = explode('=', $pair, 2);
            $out[$k] = $v;
        }

        return $out;
    }

    private function validateCustom(Request $request): void
    {
        validator($request->all(), [])->after(function (Validator $v) use ($request) {
            if ($request->filled('sms_custom_endpoint') && ($problem = SafeUrl::problem($request->input('sms_custom_endpoint')))) {
                $v->errors()->add('sms_custom_endpoint', $problem);
            }
            if ($request->filled('sms_custom_body') && CustomHttpProvider::buildPayload($request->input('sms_custom_body'), '+2348000000000', 'x', 'x') === null) {
                $v->errors()->add('sms_custom_body', 'The body template must be a valid JSON object.');
            }
            if ($request->filled('sms_custom_body') && ! str_contains($request->input('sms_custom_body'), '{message}')) {
                $v->errors()->add('sms_custom_body', 'The body template must include the {message} placeholder.');
            }
            if ($request->filled('sms_custom_headers') && count(CustomHttpProvider::parseHeaders($request->input('sms_custom_headers'))) !== count(array_filter(preg_split('/\R/', trim($request->input('sms_custom_headers')))))) {
                $v->errors()->add('sms_custom_headers', 'Write one header per line as Name: value.');
            }
            foreach (['sms_custom_success_path', 'sms_custom_message_id_path'] as $f) {
                if ($request->filled($f) && ! preg_match('/^[A-Za-z0-9_\-]+(\.[A-Za-z0-9_\-]+)*$/', $request->input($f))) {
                    $v->errors()->add($f, 'Use a dot path such as data.status.');
                }
            }
        })->validate();
    }
}
