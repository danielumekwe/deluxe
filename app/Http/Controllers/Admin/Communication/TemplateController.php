<?php

namespace App\Http\Controllers\Admin\Communication;

use App\Http\Controllers\Controller;
use App\Mail\TemplatedMail;
use App\Models\IntegrationAudit;
use App\Models\NotificationTemplate;
use App\Models\WhatsAppTemplate;
use App\Services\Communication\Notifications\NotificationEvents;
use App\Services\Communication\Notifications\TemplateRenderer;
use App\Services\Communication\Sms\SmsManager;
use App\Support\HtmlSanitizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class TemplateController extends Controller
{
    public function index()
    {
        NotificationTemplate::ensureAll();
        $order = array_keys(NotificationEvents::definitions());

        return view('admin.communication.templates.index', [
            'templates' => NotificationTemplate::with('whatsappTemplate')->get()->sortBy(fn ($t) => array_search($t->event, $order, true))->values(),
        ]);
    }

    public function edit(NotificationTemplate $template)
    {
        return view('admin.communication.templates.edit', [
            'template' => $template,
            'waTemplates' => WhatsAppTemplate::orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, NotificationTemplate $template)
    {
        $data = $this->validated($request);
        $data['email_enabled'] = $request->boolean('email_enabled');
        $data['sms_enabled'] = $request->boolean('sms_enabled');
        $data['whatsapp_enabled'] = $request->boolean('whatsapp_enabled');
        $data += $this->whatsappMapping($request);

        $flat = fn (array $a) => array_map(fn ($v) => is_array($v) ? json_encode($v) : (string) $v, $a);
        $changed = array_keys(array_diff_assoc($flat($data), $flat($template->only(array_keys($data)))));
        $template->update($data);
        IntegrationAudit::record('templates', 'updated', [$template->event.': '.(implode(', ', $changed) ?: 'no changes')]);

        return back()->with('success', $template->label().' template saved.');
    }

    /** Render the unsaved form with sample data. */
    public function preview(Request $request, NotificationTemplate $template): JsonResponse
    {
        $data = $request->validate([
            'email_subject' => ['nullable', 'string', 'max:255'],
            'email_body' => ['nullable', 'string', 'max:20000'],
            'sms_body' => ['nullable', 'string', 'max:1000'],
        ]);
        $vars = TemplateRenderer::sampleVariables();
        $body = HtmlSanitizer::clean((string) ($data['email_body'] ?? ''));
        $sms = TemplateRenderer::render((string) ($data['sms_body'] ?? ''), $vars);

        return response()->json([
            'subject' => TemplateRenderer::render((string) ($data['email_subject'] ?? ''), $vars),
            'html' => (new TemplatedMail('', TemplateRenderer::render($body, $vars, html: true)))->render(),
            'sms' => $sms,
            'segments' => SmsManager::segments($sms),
            'unknown' => array_values(array_unique(array_merge(
                TemplateRenderer::unknownVariables((string) ($data['email_subject'] ?? '')),
                TemplateRenderer::unknownVariables($body),
                TemplateRenderer::unknownVariables((string) ($data['sms_body'] ?? '')),
            ))),
        ]);
    }

    public function restore(NotificationTemplate $template)
    {
        $template->restoreDefault();
        IntegrationAudit::record('templates', 'restored_default', [$template->event]);

        return redirect()->route('admin.comm.templates.edit', $template)->with('success', 'Default template restored.');
    }

    public function toggle(Request $request, NotificationTemplate $template)
    {
        $channel = $request->validate(['channel' => ['required', Rule::in(['email', 'sms', 'whatsapp'])]])['channel'];
        $field = $channel.'_enabled';
        if ($channel === 'whatsapp' && ! $template->whatsapp_enabled && ($problem = $template->whatsappProblem())) {
            return back()->with('error', $template->label().': '.$problem.' Edit the template to choose a WhatsApp template.');
        }
        $template->update([$field => ! $template->{$field}]);
        IntegrationAudit::record('templates', ($template->{$field} ? 'enabled_' : 'disabled_').$channel, [$template->event]);

        return back()->with('success', $template->label().': '.($channel === 'whatsapp' ? 'WhatsApp' : strtoupper($channel)).' '.($template->{$field} ? 'on' : 'off').'.');
    }

    /** WhatsApp: which approved template to use and which variable fills each {{n}} parameter. */
    private function whatsappMapping(Request $request): array
    {
        $data = validator($request->all(), [
            'whatsapp_template_id' => [$request->boolean('whatsapp_enabled') ? 'required' : 'nullable', 'exists:whatsapp_templates,id'],
            'whatsapp_parameters' => ['nullable', 'array', 'max:20'],
            'whatsapp_parameters.*' => ['required', Rule::in(array_keys(NotificationEvents::VARIABLES))],
        ], ['whatsapp_template_id.required' => 'Choose an approved WhatsApp template, or turn WhatsApp off for this event.'])
            ->after(function (Validator $v) use ($request) {
                $wa = WhatsAppTemplate::find($request->input('whatsapp_template_id'));
                if (! $wa) {
                    return;
                }
                if ($request->boolean('whatsapp_enabled') && ! $wa->usable()) {
                    $v->errors()->add('whatsapp_template_id', "{$wa->label()} cannot be used: {$wa->statusLabel()}".($wa->unsupported_reason ? " ({$wa->unsupported_reason})" : '').'.');
                }
                if (count((array) $request->input('whatsapp_parameters', [])) !== count($wa->placeholders())) {
                    $v->errors()->add('whatsapp_parameters', 'Choose a variable for each of the template\'s '.count($wa->placeholders()).' parameter(s).');
                }
            })->validate();

        return [
            'whatsapp_template_id' => $data['whatsapp_template_id'] ?? null,
            'whatsapp_parameters' => array_values($data['whatsapp_parameters'] ?? []),
        ];
    }

    private function validated(Request $request): array
    {
        $request->merge(['email_body' => HtmlSanitizer::clean((string) $request->input('email_body'))]);

        return validator($request->all(), [
            'recipients' => ['required', Rule::in(array_keys(NotificationEvents::RECIPIENTS))],
            'email_subject' => ['required', 'string', 'max:200', 'not_regex:/[\r\n]/'],
            'email_body' => ['required', 'string', 'max:20000'],
            'sms_body' => ['required', 'string', 'max:640'],
        ], ['email_body.required' => 'The email body is empty (or contained only content that is not allowed).'])
            ->after(function (Validator $v) use ($request) {
                foreach (['email_subject', 'email_body', 'sms_body'] as $field) {
                    if ($unknown = TemplateRenderer::unknownVariables((string) $request->input($field))) {
                        $v->errors()->add($field, 'Unknown variable(s): '.implode(', ', array_map(fn ($u) => '{{'.$u.'}}', $unknown)).'. Use only the variables listed.');
                    }
                }
            })->validate();
    }
}
