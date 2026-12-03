<?php

namespace App\Services\Communication\Notifications;

use App\Enums\ParcelStatus;
use App\Models\Parcel;

/** Parcel notification events and their default templates. Email and SMS only. */
class NotificationEvents
{
    public const RECIPIENTS = ['recipient' => 'Receiver', 'sender' => 'Sender (merchant)', 'both' => 'Receiver and sender'];

    public const VARIABLES = [
        'company_name' => ['Your company name', 'Delix Logistics'],
        'tracking_number' => ['Parcel tracking number', 'DLX-8F3K2Q'],
        'sender_name' => ['Merchant / sender name', 'Acme Stores'],
        'recipient_name' => ['Receiver name', 'Ada Okafor'],
        'parcel_description' => ['Parcel description or category', 'Electronics: 1 x phone'],
        'origin' => ['Origin branch / pickup location', 'Lagos Hub'],
        'destination' => ['Destination city / address', 'Abuja'],
        'current_status' => ['Latest status title', 'Out for delivery'],
        'tracking_url' => ['Public tracking page link', 'https://example.com/track/DLX-8F3K2Q'],
        'estimated_delivery' => ['Estimated delivery date', 'Fri, Dec 6, 2026'],
        'support_phone' => ['Support phone number', '+234 800 000 0000'],
    ];

    /**
     * key => [label, when, recipients, email on, sms on, subject, email body (HTML), sms body]
     */
    public static function definitions(): array
    {
        $track = '<p><a href="{{tracking_url}}">Track your parcel</a> any time with tracking number <strong>{{tracking_number}}</strong>.</p>';
        $sign = '<p>Questions? Call us on {{support_phone}}.</p><p>{{company_name}}</p>';
        $mk = fn (string $label, string $when, string $recipients, bool $email, bool $sms, string $subject, string $intro, string $sms_body) => [
            'label' => $label, 'when' => $when, 'recipients' => $recipients, 'email_enabled' => $email, 'sms_enabled' => $sms,
            'email_subject' => $subject, 'email_body' => "<p>Hello {{recipient_name}},</p>{$intro}{$track}{$sign}", 'sms_body' => $sms_body,
        ];

        return [
            'parcel_registered' => array_merge($mk('Parcel registered', 'A parcel is created', 'sender', true, false,
                'Parcel {{tracking_number}} registered',
                '<p>Your parcel for <strong>{{recipient_name}}</strong> ({{destination}}) has been registered and is awaiting pickup.</p>',
                '{{company_name}}: parcel {{tracking_number}} for {{recipient_name}} is registered. Track: {{tracking_url}}'),
                ['email_body' => '<p>Hello {{sender_name}},</p><p>Your parcel for <strong>{{recipient_name}}</strong> ({{destination}}) has been registered and is awaiting pickup.</p>'.$track.$sign]),
            'tracking_generated' => $mk('Tracking number generated', 'A parcel is created (sent to the receiver)', 'recipient', true, true,
                'Your tracking number: {{tracking_number}}',
                '<p>{{sender_name}} has sent you a parcel ({{parcel_description}}). Estimated delivery: <strong>{{estimated_delivery}}</strong>.</p>',
                '{{company_name}}: {{sender_name}} sent you a parcel. Tracking no. {{tracking_number}}. Track: {{tracking_url}}'),
            'picked_up' => $mk('Picked up', 'Status changes to Picked up', 'recipient', true, false,
                'Parcel {{tracking_number}} picked up',
                '<p>Your parcel from {{sender_name}} has been picked up and is on its way to our facility.</p>',
                '{{company_name}}: parcel {{tracking_number}} has been picked up. Track: {{tracking_url}}'),
            'arrived_origin_facility' => $mk('Arrived at origin facility', 'First arrival at a branch', 'recipient', true, false,
                'Parcel {{tracking_number}} arrived at {{origin}}',
                '<p>Your parcel has arrived at our {{origin}} facility.</p>',
                '{{company_name}}: parcel {{tracking_number}} arrived at {{origin}}.'),
            'departed_origin_facility' => $mk('Departed origin facility', 'Leaves the first branch', 'recipient', true, false,
                'Parcel {{tracking_number}} has left {{origin}}',
                '<p>Your parcel has left our {{origin}} facility and is heading to {{destination}}.</p>',
                '{{company_name}}: parcel {{tracking_number}} departed {{origin}} for {{destination}}.'),
            'in_transit' => $mk('In transit', 'Status changes to In transit (later legs)', 'recipient', true, false,
                'Parcel {{tracking_number}} is in transit',
                '<p>Your parcel is in transit to {{destination}}.</p>',
                '{{company_name}}: parcel {{tracking_number}} is in transit. Track: {{tracking_url}}'),
            'arrived_destination_facility' => $mk('Arrived at destination facility', 'Arrives at a branch after transit', 'recipient', true, false,
                'Parcel {{tracking_number}} arrived in {{destination}}',
                '<p>Your parcel has arrived at our destination facility and will be scheduled for delivery.</p>',
                '{{company_name}}: parcel {{tracking_number}} arrived at the destination facility.'),
            'out_for_delivery' => $mk('Out for delivery', 'Status changes to Out for delivery', 'recipient', true, true,
                'Parcel {{tracking_number}} is out for delivery',
                '<p>Good news: your parcel is out for delivery today. Please keep your phone reachable.</p>',
                '{{company_name}}: parcel {{tracking_number}} is out for delivery today. Please keep your phone on.'),
            'delivered' => $mk('Delivered', 'Status changes to Delivered', 'both', true, true,
                'Parcel {{tracking_number}} delivered',
                '<p>Your parcel has been delivered. Thank you for choosing {{company_name}}.</p>',
                '{{company_name}}: parcel {{tracking_number}} has been delivered. Thank you!'),
            'delivery_failed' => $mk('Delivery failed', 'Status changes to Failed delivery', 'both', true, true,
                'Delivery attempt failed for {{tracking_number}}',
                '<p>We could not deliver your parcel today ({{current_status}}). We will contact you to arrange another attempt.</p>',
                '{{company_name}}: we could not deliver parcel {{tracking_number}}. Call {{support_phone}} to rearrange.'),
            'returned' => $mk('Returned', 'Status changes to Returned', 'sender', true, false,
                'Parcel {{tracking_number}} returned',
                '<p>Parcel {{tracking_number}} for {{recipient_name}} has been returned to the sender.</p>',
                '{{company_name}}: parcel {{tracking_number}} was returned to the sender.'),
            'tracking_update' => $mk('Custom tracking update', 'Staff add an update and tick "Notify customer"', 'recipient', true, true,
                'Update on parcel {{tracking_number}}: {{current_status}}',
                '<p>There is an update on your parcel: <strong>{{current_status}}</strong>.</p>',
                '{{company_name}}: update on parcel {{tracking_number}}: {{current_status}}. Track: {{tracking_url}}'),
        ];
    }

    public static function exists(string $event): bool
    {
        return array_key_exists($event, static::definitions());
    }

    /** Which event a core status change triggers. */
    public static function forStatus(Parcel $parcel, ?ParcelStatus $from, ParcelStatus $to): ?string
    {
        $wasInTransit = fn () => $parcel->events()->where('status', ParcelStatus::InTransit->value)->exists();

        return match ($to) {
            ParcelStatus::PickedUp => 'picked_up',
            ParcelStatus::AtBranch => $wasInTransit() ? 'arrived_destination_facility' : 'arrived_origin_facility',
            ParcelStatus::InTransit => $from === ParcelStatus::AtBranch
                && $parcel->events()->where('status', ParcelStatus::InTransit->value)->count() <= 1 ? 'departed_origin_facility' : 'in_transit',
            ParcelStatus::OutForDelivery => 'out_for_delivery',
            ParcelStatus::Delivered => 'delivered',
            ParcelStatus::FailedDelivery => 'delivery_failed',
            ParcelStatus::Returned => 'returned',
            default => null,
        };
    }
}
