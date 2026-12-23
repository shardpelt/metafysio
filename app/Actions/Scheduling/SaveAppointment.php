<?php

namespace App\Actions\Scheduling;

use App\Enums\Scheduling\AppointmentChange;
use App\Exceptions\TimeTaken;
use App\Mail\AppointmentMail;
use App\Mail\PracticeNotice;
use App\Models\Content\Text;
use App\Models\Scheduling\Appointment;
use App\Support\Languages;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/**
 * Stores a new or a changed appointment and emails the booker and the practice, for the actions that book, move
 * and cancel.
 */
class SaveAppointment
{
    /** PostgreSQL's code for an exclusion constraint that is broken. */
    private const string OVERLAP = '23P01';

    /**
     * @throws TimeTaken
     */
    public function handle(Appointment $appointment, AppointmentChange $change): Appointment
    {
        try {
            // In a transaction of its own, so that a refusal leaves one around it usable.
            DB::transaction(fn () => $appointment->save());
        } catch (QueryException $e) {
            $appointment->discardChanges();

            throw $e->getCode() === self::OVERLAP ? new TimeTaken(previous: $e) : $e;
        }

        // A second tap changed nothing, and sends nothing. Nor does what staff write down afterwards.
        if (($appointment->wasRecentlyCreated || $appointment->wasChanged()) && $appointment->starts_at->isFuture()) {
            $this->email($appointment, $change);
        }

        return $appointment;
    }

    private function email(Appointment $appointment, AppointmentChange $change): void
    {
        if ($appointment->email) {
            Mail::queue(new AppointmentMail($appointment, $change)->locale($appointment->locale));
        }

        if (filled((string) Text::current()['contact.email'])) {
            Mail::queue(new PracticeNotice($appointment, $change)->locale(Languages::main()));
        }
    }
}
