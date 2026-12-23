<?php

namespace App\Mail;

use App\Enums\Scheduling\AppointmentChange;
use App\Models\Content\Text;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Tells the practice when, not who: that is behind the login. In English, like the practice side.
 */
class PracticeNotice extends AboutAppointment
{
    public function envelope(): Envelope
    {
        return new Envelope(to: [(string) Text::current()['contact.email']], subject: $this->title());
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.practice-notice', with: ['title' => $this->title()]);
    }

    private function title(): string
    {
        return match ($this->change) {
            AppointmentChange::Booked => 'New appointment',
            AppointmentChange::Moved => 'Appointment moved',
            AppointmentChange::Cancelled => 'Appointment cancelled',
        };
    }
}
