<?php

namespace App\Mail;

use App\Enums\Scheduling\AppointmentChange;
use App\Models\Content\Text;
use App\Models\Scheduling\Appointment;
use App\Models\User;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Tells the practice when and with whom, not who comes: that is behind the login. In English, like the practice side.
 */
class PracticeNotice extends AboutAppointment
{
    /**
     * @param  User|null  $before  who had it, when a colleague took it over
     */
    public function __construct(Appointment $appointment, AppointmentChange $change, public readonly ?User $before = null)
    {
        parent::__construct($appointment, $change);
    }

    /**
     * The practice's own address, the practitioner, and who had it before.
     *
     * @return list<string>
     */
    public static function receivers(Appointment $appointment, ?User $before = null): array
    {
        return array_values(array_unique(array_filter([
            (string) Text::current()['contact.email'],
            $appointment->practitioner->is_active ? $appointment->practitioner->email : null,
            $before?->is_active ? $before->email : null,
        ])));
    }

    public function envelope(): Envelope
    {
        return new Envelope(to: self::receivers($this->appointment, $this->before), subject: $this->title());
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
