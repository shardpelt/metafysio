<?php

namespace App\Enums\Scheduling;

/**
 * An appointment's life: docs/design/booking.md. A cancelled one frees its time; the others keep it.
 */
enum AppointmentStatus: string
{
    case Booked = 'booked';
    case Cancelled = 'cancelled';
    case Attended = 'attended';
    case Missed = 'missed';
}
