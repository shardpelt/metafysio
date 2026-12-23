<?php

namespace App\Mail;

use App\Models\Content\Text;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Tells the practice that there is a message, not from whom or about what: that is behind the login.
 */
class MessageNotice extends QueuedMail
{
    public function envelope(): Envelope
    {
        return new Envelope(to: [(string) Text::current()['contact.email']], subject: 'New message');
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.message-notice');
    }
}
