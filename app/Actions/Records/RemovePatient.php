<?php

namespace App\Actions\Records;

use App\Models\Patients\Patient;
use App\Models\Records\Erasure;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Removes an empty patient: one made by mistake, or the second record of someone. On the list of erasures too, or a
 * restored backup brings it back.
 */
class RemovePatient
{
    public function handle(Patient $patient, User $by): void
    {
        // Together: the database refuses to remove one who has a visit after all, and then the line may not stay either.
        DB::transaction(function () use ($patient, $by) {
            // Locked first, as whoever erases the dossier does, or they wait for each other. Gone since: this stops.
            Patient::query()->whereKey($patient->id)->lockForUpdate()->firstOrFail('id');

            Erasure::create(['patient_id' => $patient->id, 'appointment_ids' => [], 'user_id' => $by->id]);
            $patient->delete();
        });
    }
}
