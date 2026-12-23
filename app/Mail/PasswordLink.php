<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * The link to choose a new password. Encrypted in the queue, because whoever reads the token there can use it.
 */
class PasswordLink extends QueuedMail implements ShouldBeEncrypted
{
    public function __construct(public readonly User $staff, public readonly string $token) {}

    public function envelope(): Envelope
    {
        return new Envelope(to: [$this->staff->email], subject: 'Choose a new password');
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.password-link');
    }
}
