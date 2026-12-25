<?php

namespace App\Mail;

use App\Enums\Scheduling\AppointmentChange;
use App\Models\Content\Text;
use App\Support\CalendarFile;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Tells the booker, who may be someone else than who comes. So it names neither the person nor the service: those
 * are on the page that the button opens.
 */
class AppointmentMail extends AboutAppointment
{
    public function send($mailer)
    {
        $sent = parent::send($mailer);

        if ($sent && ($this->appointment->mail_failed_at || $this->appointment->awaits_cancel_mail)) {
            $this->appointment->markMailFailed(null, $this->change);
        }

        return $sent;
    }

    /** After the last try: Today shows whom to call. */
    public function failed(): void
    {
        // shortcut: an address that the mail server takes and only later sends back isn't noticed. That needs the
        // webhook of the mail service, once there is one.
        $this->appointment->markMailFailed(now(), $this->change);
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            to: [$this->appointment->email],
            replyTo: array_filter([(string) Text::current()['contact.email']]),
            subject: $this->title(),
        );
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.appointment', with: [
            'title' => $this->title(),
            'address' => (string) Text::current()['contact.address'],
        ]);
    }

    /**
     * @return list<Attachment>
     */
    public function attachments(): array
    {
        return $this->change === AppointmentChange::Cancelled ? [] : [
            Attachment::fromData(fn () => CalendarFile::of($this->appointment), CalendarFile::NAME)->withMime(CalendarFile::TYPE),
        ];
    }

    protected function title(): string
    {
        return match ($this->change) {
            AppointmentChange::Booked => __('Your appointment is booked'),
            AppointmentChange::Moved => __('Your appointment has moved'),
            AppointmentChange::Cancelled => __('Your appointment is cancelled'),
        };
    }
}
