<?php

namespace App\Actions\Records;

use App\Models\Dossier\Episode;
use App\Models\Patients\Patient;
use App\Models\Records\Erasure;
use App\Models\Scheduling\Appointment;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Really removes what an erasure names, and nothing else. Doing it again removes what a restored backup brought back.
 * The database refuses it while the patient has a visit that isn't on the list, so that one can't go by mistake.
 */
class ApplyErasure
{
    /**
     * @return bool whether there was anything left of it
     */
    public function handle(Erasure $erasure): bool
    {
        return DB::transaction(function () use ($erasure) {
            // All locked before the first one goes, or whoever moves one to the hour of another waits for us and we for them.
            $appointments = Appointment::query()->with('intake')
                ->whereKey($erasure->appointment_ids)
                ->orderBy('id')->lockForUpdate()->get();

            // One by one, in the order that the foreign keys allow: each leaves a line in the audit log.
            $rows = [
                ...$appointments->pluck('intake')->filter(),
                ...$appointments,
                ...Episode::query()->whereKey($erasure->episode_id)->orWhere('patient_id', $erasure->patient_id)->get(),
                ...Patient::query()->whereKey($erasure->patient_id)->get(),
            ];
            array_walk($rows, fn (Model $row) => $row->delete());

            return $rows !== [];
        });
    }
}
