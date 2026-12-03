<?php

namespace App\Mail;

use App\Models\Setting;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** A branded email whose subject and (already sanitised) HTML body come from a template. */
class TemplatedMail extends Mailable
{
    public function __construct(public string $mailSubject, public string $bodyHtml) {}

    public function envelope(): Envelope
    {
        $replyTo = Setting::get('mail_reply_to');

        return new Envelope(
            subject: $this->mailSubject,
            replyTo: $replyTo ? [new Address($replyTo)] : [],
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.templated', with: ['body' => $this->bodyHtml]);
    }
}
