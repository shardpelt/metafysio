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
            // In a transaction of its own, so that a refusal leaves one around it usable.
            DB::transaction(function () use ($appointment) {
                $this->waitForTurn($appointment);
                $appointment->save();
            });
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

    /**
     * One at a time per practitioner. Without it, those who save at the same moment wait for each other, and
     * PostgreSQL stops them with an error that isn't about the time.
     */
    private function waitForTurn(Appointment $appointment): void
    {
        User::query()
            // Whoever gives it away too, and always in the same order, or two who swap a visit wait for each other.
            ->whereKey([$appointment->getOriginal('practitioner_id'), $appointment->practitioner_id])
            ->orderBy('id')
            // Not lockForUpdate(): that also stops every line in the audit log that points to them.
            ->lock('for no key update')
            ->get('id');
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
