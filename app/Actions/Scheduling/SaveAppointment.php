<?php

namespace App\Actions\Scheduling;

use App\Enums\Scheduling\AppointmentChange;
use App\Exceptions\TimeTaken;
use App\Mail\AppointmentMail;
use App\Mail\PracticeNotice;
use App\Models\Scheduling\Appointment;
use App\Models\User;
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
            // In a transaction of its own, so that a refusal leaves one around it usable. More than once, because two at
            // the same moment can wait for each other: PostgreSQL then stops one, whose next try finds the time taken.
            DB::transaction(fn () => $appointment->save(), attempts: 3);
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

        $before = $appointment->wasChanged('practitioner_id') ? User::query()->whereKey($appointment->getPrevious()['practitioner_id'])->first() : null;

        if (PracticeNotice::receivers($appointment, $before)) {
            Mail::queue(new PracticeNotice($appointment, $change, $before)->locale(Languages::main()));
        }
    }
}
