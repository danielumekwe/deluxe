<?php

namespace App\Notifications;

use App\Models\NotificationLog;
use App\Models\Parcel;
use App\Models\ParcelEvent;
use App\Models\Setting;
use App\Notifications\Channels\SmsChannel;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ParcelStatusUpdated extends Notification
{
    public function __construct(
        public Parcel $parcel,
        public ParcelEvent $event,
        public bool $forMerchant = false,
    ) {}

    public function via(object $notifiable): array
    {
        $channels = [];
        if (Setting::get('notify_email') && $notifiable->routeNotificationFor('mail', $this)) {
            $channels[] = 'mail';
        }
        if (! $this->forMerchant && Setting::get('notify_sms') && $notifiable->routeNotificationFor('sms', $this)) {
            $channels[] = SmsChannel::class;
        }

        return $channels;
    }

    public function toMail(object $notifiable): MailMessage
    {
        $company = Setting::get('company_name');
        $status = $this->event->title;
        $to = $notifiable->routeNotificationFor('mail', $this);
        $to = is_array($to) ? implode(', ', array_keys($to) ?: $to) : (string) $to;

        NotificationLog::create([
            'parcel_id' => $this->parcel->id,
            'channel' => 'email',
            'recipient' => $to,
            'message' => "Parcel {$this->parcel->tracking_code}: {$status}",
            'status' => 'sent',
        ]);

        $mail = (new MailMessage)
            ->subject("[{$company}] Parcel {$this->parcel->tracking_code}: {$status}")
            ->greeting($this->forMerchant ? 'Hello '.$this->parcel->merchant->contact_name.',' : 'Hello '.$this->parcel->recipient_name.',')
            ->line("Update for parcel **{$this->parcel->tracking_code}**: **{$status}**.");

        if ($this->event->location) {
            $mail->line('Location: '.$this->event->location);
        }
        if ($this->event->note && $this->event->is_public) {
            $mail->line($this->event->note);
        }

        return $mail->action('Track parcel', route('track.show', $this->parcel->tracking_code))
            ->line('Thank you for choosing '.$company.'.');
    }

    public function toSms(object $notifiable): string
    {
        return strtr((string) Setting::get('sms_template'), [
            '{company}' => Setting::get('company_name'),
            '{code}' => $this->parcel->tracking_code,
            '{status}' => $this->event->title,
            '{name}' => $this->parcel->recipient_name,
            '{url}' => route('track.show', $this->parcel->tracking_code),
        ]);
    }
}
