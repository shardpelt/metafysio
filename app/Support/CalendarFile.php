<?php

namespace App\Support;

use App\Models\Content\Text;
use App\Models\Scheduling\Appointment;

/**
 * An appointment for the calendar on someone's phone (iCalendar, RFC 5545). It says only the practice, the time and
 * the address, because people share their calendar.
 */
final class CalendarFile
{
    public const string NAME = 'appointment.ics';

    public const string TYPE = 'text/calendar; charset=utf-8';

    public static function of(Appointment $appointment): string
    {
        $utc = 'Ymd\THis\Z';
        $address = (string) Text::current()['contact.address'];

        return implode("\r\n", array_filter([
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//'.config('app.name').'//Booking//EN',
            'BEGIN:VEVENT',
            // The same id with a higher number replaces the one from before the move.
            "UID:{$appointment->id}",
            'SEQUENCE:'.(int) $appointment->created_at->diffInSeconds($appointment->updated_at),
            'DTSTAMP:'.$appointment->updated_at->utc()->format($utc),
            'DTSTART:'.$appointment->starts_at->utc()->format($utc),
            'DTEND:'.$appointment->ends_at->utc()->format($utc),
            'SUMMARY:'.self::escape(config('app.name')),
            $address === '' ? null : 'LOCATION:'.self::escape($address),
            'END:VEVENT',
            'END:VCALENDAR',
            '',
        ], fn (?string $line) => $line !== null));
    }

    private static function escape(string $text): string
    {
        return str_replace(['\\', ';', ',', "\r\n", "\n"], ['\\\\', '\;', '\,', '\n', '\n'], $text);
    }
}
