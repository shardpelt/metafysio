<?php

namespace App\Mail;

use App\Models\Content\Text;
use App\Models\Scheduling\Appointment;
use App\Support\VisitorLogin;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * The link to someone's own visits. Only sent when that address has any. The page that asked for it can't tell, and
 * neither can whoever measures how long it took: it is looked up here, in the queue.
 */
class VisitsLink extends QueuedMail
{
    public function __construct(public readonly string $code) {}

    public function send($mailer)
    {
        $email = VisitorLogin::email($this->code);

        return $email && Appointment::query()->bookedWith($email)->exists() ? parent::send($mailer) : null;
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            to: [(string) VisitorLogin::email($this->code)],
            replyTo: array_filter([(string) Text::current()['contact.email']]),
            subject: __('The link to your visits'),
        );
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.visits-link');
    }
}
