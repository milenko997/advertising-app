<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Sent to the OLD address when a user changes their email. */
class EmailChangedMail extends Mailable
{
    public function __construct(
        public string $displayName,
        public string $newEmail,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Email adresa naloga je promenjena | Transporteri');
    }

    public function content(): Content
    {
        return new Content(markdown: 'emails.email_changed');
    }
}
