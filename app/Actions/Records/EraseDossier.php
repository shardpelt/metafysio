<?php

namespace App\Actions\Records;

use App\Models\Patients\Patient;
use App\Models\Records\Erasure;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Removes everything about a patient, at their request, and keeps a list of ids to do it again after a restore.
 */
class EraseDossier
{
    public function __construct(private readonly ApplyErasure $apply) {}

    /**
     * @return bool false when they still expect a visit: they would get no email that it is off
     */
    public function handle(Patient $patient, User $by): bool
    {
        return DB::transaction(function () use ($patient, $by) {
            // Locked first, as whoever opens an episode does, or they wait for us and we for them. And before the list
            // is made, or a visit that a colleague links right now is erased but not on it. Gone since: this stops.
            Patient::query()->whereKey($patient->id)->lockForUpdate()->firstOrFail('id');

            // Then the visits, before anything is decided: a colleague may be moving one, or giving it to its right patient.
            $visits = $patient->appointments()->orderBy('id')->lockForUpdate()->pluck('id')->all();

            if ($patient->comingAppointments()->exists()) {
                return false;
            }

            $this->apply->handle(Erasure::create([
                'patient_id' => $patient->id,
                'appointment_ids' => $visits,
                'user_id' => $by->id,
            ]));

            return true;
        });
    }
}
