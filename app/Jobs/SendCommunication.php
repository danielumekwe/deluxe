<?php

namespace App\Jobs;

use App\Mail\TemplatedMail;
use App\Models\NotificationLog;
use App\Models\Setting;
use App\Models\WhatsAppTemplate;
use App\Services\Communication\MailSettings;
use App\Services\Communication\Sms\SmsManager;
use App\Services\Communication\Sms\SmsResult;
use App\Services\Communication\WhatsApp\WhatsAppCloud;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\Jobs\SyncJob;
use Illuminate\Support\Facades\Mail;
use Throwable;

/** Sends one logged message and records the provider's answer. */
class SendCommunication implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 4;

    public int $timeout = 90;

    /** Exponential backoff before automatic retries (timeouts, rate limits, provider errors): 1, 4, 16 minutes. */
    public const BACKOFF = [60, 240, 960];

    public function __construct(public int $logId) {}

    public function handle(SmsManager $sms, WhatsAppCloud $whatsapp): void
    {
        $log = NotificationLog::find($this->logId);
        if (! $log || $log->message === null || in_array($log->status, ['accepted', 'delivered'], true)) {
            return; // gone, nothing to send, or already sent (never send twice)
        }

        $log->update(['status' => 'sending', 'attempts' => $log->attempts + 1]);
        $result = match ($log->channel) {
            'email' => $this->sendEmail($log),
            'whatsapp' => $this->sendWhatsApp($whatsapp, $log),
            default => $this->sendSms($sms, $log),
        };

        if ($result->ok()) {
            $log->update(['status' => 'accepted', 'provider_message_id' => $result->messageId ? mb_substr($result->messageId, 0, 255) : null,
                'response' => $result->summary, 'error' => null, 'sent_at' => now()]);

            return;
        }

        // Automatic retries need a real queue; with the sync driver the failure is recorded for manual retry.
        $retry = $result->retryable && $this->job && ! $this->job instanceof SyncJob && $this->attempts() < $this->tries;
        $log->update(['status' => $retry ? 'queued' : $result->status, 'error' => $result->summary, 'response' => $result->summary]);
        if ($retry) {
            $this->release(self::BACKOFF[$this->attempts() - 1] ?? 960);
        }
    }

    private function sendEmail(NotificationLog $log): SmsResult
    {
        if (! MailSettings::enabled()) {
            return SmsResult::rejected('Email sending is turned off or not configured.');
        }
        try {
            MailSettings::apply();
            $sent = Mail::to($log->recipient)->send(new TemplatedMail((string) $log->subject, $log->message));
            $id = $sent?->getMessageId();

            return SmsResult::accepted($id, 'Accepted by the mail server'.($id ? '' : ' (no message ID returned)'));
        } catch (Throwable $e) {
            return SmsResult::failed(MailSettings::explain($e), true);
        }
    }

    private function sendSms(SmsManager $sms, NotificationLog $log): SmsResult
    {
        if (! SmsManager::enabled()) {
            return SmsResult::rejected('SMS sending is turned off or not configured.');
        }
        $log->update(['provider' => Setting::get('sms_provider')]);

        return $sms->send($log->recipient, $log->message);
    }

    private function sendWhatsApp(WhatsAppCloud $whatsapp, NotificationLog $log): SmsResult
    {
        if (! WhatsAppCloud::enabled()) {
            return SmsResult::rejected('WhatsApp sending is turned off or not configured.');
        }
        $payload = json_decode((string) $log->message, true);
        $template = WhatsAppTemplate::find($payload['template_id'] ?? null);
        if (! $template) {
            return SmsResult::rejected('The WhatsApp template was removed from this app.');
        }

        return $whatsapp->sendTemplate($log->recipient, $template, (array) ($payload['values'] ?? []));
    }

    public function failed(?Throwable $e): void
    {
        NotificationLog::whereKey($this->logId)->whereIn('status', ['queued', 'sending'])
            ->update(['status' => 'failed', 'error' => 'Job failed: '.mb_substr((string) $e?->getMessage(), 0, 300)]);
    }
}
