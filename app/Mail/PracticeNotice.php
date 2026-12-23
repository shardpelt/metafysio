<?php

namespace App\Mail;

use App\Enums\Scheduling\AppointmentChange;
use App\Models\Content\Text;
use App\Models\Scheduling\Appointment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Tells the practice when and with whom, not who comes: that is behind the login. In English, like the practice side.
 */
class PracticeNotice extends AboutAppointment
{
    /**
     * The practice's own address, and the practitioner.
     *
     * @return list<string>
     */
    public static function receivers(Appointment $appointment): array
    {
        return array_values(array_unique(array_filter([
            (string) Text::current()['contact.email'],
            $appointment->practitioner->is_active ? $appointment->practitioner->email : null,
        ])));
    }

    public function envelope(): Envelope
    {
        return new Envelope(to: self::receivers($this->appointment), subject: $this->title());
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
