<?php

namespace App\Actions\Scheduling;

use App\Exceptions\TimeTaken;
use App\Models\Scheduling\Appointment;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * Stores a new or a changed appointment, for the actions that book, move and cancel.
 */
class SaveAppointment
{
    /** PostgreSQL's code for an exclusion constraint that is broken. */
    private const string OVERLAP = '23P01';

    /**
     * @throws TimeTaken
     */
    public function handle(Appointment $appointment): Appointment
    {
        try {
            // In a transaction of its own, so that a refusal leaves one around it usable.
            DB::transaction(fn () => $appointment->save());
        } catch (QueryException $e) {
            $appointment->discardChanges();

            throw $e->getCode() === self::OVERLAP ? new TimeTaken(previous: $e) : $e;
        }

        return $appointment;
    }
}
