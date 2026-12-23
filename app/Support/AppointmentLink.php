<?php

namespace App\Support;

use App\Models\Scheduling\Appointment;
use Illuminate\Support\Facades\URL;

/**
 * An address of an appointment for whoever booked it. It is all they need to open and change it, so it is signed:
 * nobody can make one up. It stops when the visit starts.
 *
 * The host is not part of the signature, because an email is written by a worker that only knows APP_URL. Neither
 * is "start", which the page adds itself, nor what Facebook and other apps put behind a link that someone shares.
 */
final class AppointmentLink
{
    /** The middleware for the routes of such an address. */
    public const string SIGNED = 'signed:relative,start,fbclid,utm_source,utm_medium,utm_campaign,utm_term,utm_content';

    /**
     * @param  string  $page  the last part of the route's name: "show", "edit", "calendar" or "intake"
     */
    public static function to(string $page, Appointment $appointment, string $locale): string
    {
        return url(URL::temporarySignedRoute("booking.appointments.{$page}", $appointment->starts_at, [
            'locale' => $locale, 'appointment' => $appointment,
        ], absolute: false));
    }
}
