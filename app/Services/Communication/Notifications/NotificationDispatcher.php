<?php

namespace App\Services\Communication\Notifications;

use App\Jobs\SendCommunication;
use App\Models\NotificationLog;
use App\Models\NotificationTemplate;
use App\Models\Parcel;
use App\Models\ParcelEvent;
use App\Models\Setting;
use App\Services\Communication\MailSettings;
use App\Services\Communication\Sms\SmsManager;
use App\Services\Communication\WhatsApp\WhatsAppCloud;
use Illuminate\Database\UniqueConstraintViolationException;
use Throwable;

/**
 * Turns a parcel event into queued email, SMS and WhatsApp messages. Each message is logged first
 * (status "queued") with a de-duplication key, then sent by a queued job after the
 * database transaction commits, so status updates are never slowed down by providers.
 */
class NotificationDispatcher
{
    public function dispatch(Parcel $parcel, string $event, ?ParcelEvent $parcelEvent = null): void
    {
        try {
            $this->queue($parcel, $event, $parcelEvent);
        } catch (Throwable $e) {
            report($e); // a notification problem must never block a parcel update
        }
    }

    private function queue(Parcel $parcel, string $event, ?ParcelEvent $parcelEvent): void
    {
        if (! NotificationEvents::exists($event)) {
            return;
        }
        $template = NotificationTemplate::forEvent($event);
        $email = $template->email_enabled && MailSettings::enabled();
        $sms = $template->sms_enabled && SmsManager::enabled();
        $wa = $template->whatsapp_enabled && WhatsAppCloud::enabled() && $template->whatsappProblem() === null;
        if (! $email && ! $sms && ! $wa) {
            return;
        }

        $vars = TemplateRenderer::variablesFor($parcel, $parcelEvent);
        foreach ($this->recipients($parcel, $template->recipients) as $who) {
            if ($email && $who['email'] && filter_var($who['email'], FILTER_VALIDATE_EMAIL)) {
                $this->log($parcel, $event, $parcelEvent, 'email', strtolower($who['email']), [
                    // No line breaks in headers, whatever the parcel data contains.
                    'subject' => mb_substr(preg_replace('/[\r\n]+/', ' ', TemplateRenderer::render($template->email_subject, $vars)), 0, 255),
                    'message' => TemplateRenderer::render($template->email_body, $vars, html: true),
                    'provider' => Setting::get('mail_driver'),
                ]);
            }
            if ($sms && $who['phone']) {
                $to = SmsManager::normalize($who['phone']);
                $this->log($parcel, $event, $parcelEvent, 'sms', $to ?? $who['phone'], [
                    'message' => TemplateRenderer::render($template->sms_body, $vars),
                    'provider' => Setting::get('sms_provider'),
                ], $to ? null : 'Invalid phone number; not sent.');
            }
            if ($wa && $who['phone']) {
                $to = WhatsAppCloud::normalize($who['phone']);
                $waTemplate = $template->whatsappTemplate;
                $values = array_map(fn ($var) => (string) ($vars[$var] ?? ''), $template->whatsapp_parameters ?? []);
                $this->log($parcel, $event, $parcelEvent, 'whatsapp', $to ?? $who['phone'], [
                    'subject' => mb_substr($waTemplate->label(), 0, 255),
                    // Template + parameter values are kept so the message can be retried as sent.
                    'message' => json_encode(['template_id' => $waTemplate->id, 'values' => $values, 'text' => $waTemplate->render($values)], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'provider' => 'whatsapp',
                ], $to ? null : 'Invalid phone number; not sent.');
            }
        }
    }

    /** @return list<array{email:?string, phone:?string}> */
    private function recipients(Parcel $parcel, string $rule): array
    {
        $list = [];
        if (in_array($rule, ['recipient', 'both'], true)) {
            $list[] = ['email' => $parcel->recipient_email, 'phone' => $parcel->recipient_phone];
        }
        if (in_array($rule, ['sender', 'both'], true) && ($m = $parcel->merchant)) {
            $list[] = ['email' => $m->notify_email ? $m->email : null, 'phone' => $m->phone];
        }

        return $list;
    }

    private function log(Parcel $parcel, string $event, ?ParcelEvent $parcelEvent, string $channel, string $recipient, array $content, ?string $rejected = null): void
    {
        $key = sha1(implode('|', [$parcel->id, $event, $parcelEvent?->id ?? 0, $channel, $recipient]));
        if (NotificationLog::where('dedupe_key', $key)->exists()) {
            return;
        }
        try {
            $log = NotificationLog::create([
                'parcel_id' => $parcel->id, 'channel' => $channel, 'event' => $event, 'recipient' => $recipient,
                'status' => $rejected ? 'rejected' : 'queued', 'error' => $rejected, 'dedupe_key' => $key, 'attempts' => 0,
            ] + $content);
        } catch (UniqueConstraintViolationException) {
            return; // already queued for this event: never send twice
        }

        if (! $rejected) {
            SendCommunication::dispatch($log->id)->afterCommit();
        }
    }
}
