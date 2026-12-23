<?php

namespace App\Mail;

use App\Enums\Scheduling\AppointmentChange;
use App\Enums\Scheduling\AppointmentStatus;
use App\Models\Scheduling\Appointment;

/**
 * An email about what happened to an appointment.
 */
abstract class AboutAppointment extends QueuedMail
{
    public function __construct(public readonly Appointment $appointment, public readonly AppointmentChange $change) {}

    public function send($mailer)
    {
        // Cancelled while this waited: the email that says so is on its way, and this one would contradict it.
        if ($this->change !== AppointmentChange::Cancelled && $this->appointment->status === AppointmentStatus::Cancelled) {
            return null;
        }

        return parent::send($mailer);
    }
}
