<?php

namespace App\Actions\Dossier;

use App\Models\Dossier\Episode;
use App\Models\Patients\Patient;
use App\Models\Scheduling\Appointment;
use Illuminate\Support\Facades\DB;

/**
 * Starts an episode, and puts the visit it was opened at in it.
 */
class OpenEpisode
{
    /**
     * @param  array<string, mixed>  $details
     */
    public function handle(Patient $patient, array $details, ?Appointment $appointment): Episode
    {
        return DB::transaction(function () use ($patient, $details, $appointment) {
            $episode = $patient->episodes()->create($details);
            $appointment?->putIn($episode);

            return $episode;
        });
    }
}
