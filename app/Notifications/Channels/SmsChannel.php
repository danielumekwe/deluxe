<?php

namespace App\Notifications\Channels;

use App\Contracts\SmsGateway;
use App\Models\NotificationLog;
use Illuminate\Notifications\Notification;

class SmsChannel
{
    public function __construct(private SmsGateway $gateway) {}

    public function send(object $notifiable, Notification $notification): void
    {
        $to = $notifiable->routeNotificationFor('sms', $notification);
        if (! $to || ! method_exists($notification, 'toSms')) {
            return;
        }

        $message = $notification->toSms($notifiable);
        $ok = $this->gateway->send($to, $message);

        NotificationLog::create([
            'parcel_id' => $notification->parcel->id ?? null,
            'channel' => 'sms',
            'recipient' => $to,
            'message' => $message,
            'status' => $ok ? 'sent' : 'failed',
        ]);
    }
}
