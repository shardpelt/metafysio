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

    public function handle(Patient $patient, User $by): void
    {
        DB::transaction(function () use ($patient, $by) {
            // Locked first, as whoever opens an episode does, or they wait for us and we for them. And before the list
            // is made, or a visit that a colleague links right now is erased but not on it.
            Patient::query()->whereKey($patient->id)->lockForUpdate()->get('id');

            $this->apply->handle(Erasure::create([
                'patient_id' => $patient->id,
                'appointment_ids' => $patient->appointments()->pluck('id')->all(),
                'user_id' => $by->id,
            ]));
        });
    }
}
