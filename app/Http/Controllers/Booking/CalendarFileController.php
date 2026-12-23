<?php

namespace App\Http\Controllers\Booking;

use App\Enums\Scheduling\AppointmentStatus;
use App\Http\Controllers\Controller;
use App\Models\Scheduling\Appointment;
use App\Support\CalendarFile;
use Illuminate\Http\Response;

class CalendarFileController extends Controller
{
    public function __invoke(Appointment $appointment): Response
    {
        abort_unless($appointment->status === AppointmentStatus::Booked, 404);

        // Inline: an iPhone then shows the appointment with a button to add it, instead of saving a file.
        return response(CalendarFile::of($appointment), headers: [
            'Content-Type' => CalendarFile::TYPE,
            'Content-Disposition' => 'inline; filename="'.CalendarFile::NAME.'"',
        ]);
    }
}
