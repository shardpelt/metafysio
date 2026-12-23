<?php

namespace App\Enums\Scheduling;

/**
 * What just happened to an appointment, for the emails about it.
 */
enum AppointmentChange: string
{
    case Booked = 'booked';
    case Moved = 'moved';
    case Cancelled = 'cancelled';
}
