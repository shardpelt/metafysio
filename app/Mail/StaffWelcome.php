<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Tells someone that they have a login. The button opens the page that sends a link to choose a password, and not
 * that link itself: it would stop working after an hour.
 */
class StaffWelcome extends QueuedMail
{
    public function __construct(public readonly User $staff) {}

    public function envelope(): Envelope
    {
        return new Envelope(to: [$this->staff->email], subject: 'Your login for '.config('app.name'));
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.staff-welcome');
    }
}
