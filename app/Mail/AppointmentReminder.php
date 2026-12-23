<?php

namespace App\Mail;

use App\Enums\Scheduling\AppointmentChange;
use App\Models\Scheduling\Appointment;

/**
 * The same email as the one after booking, under another title: what someone needs to know hasn't changed.
 */
class AppointmentReminder extends AppointmentMail
{
    public function __construct(Appointment $appointment)
    {
        parent::__construct($appointment, AppointmentChange::Booked);
    }

    protected function title(): string
    {
        return __('Reminder of your appointment');
    }
}
