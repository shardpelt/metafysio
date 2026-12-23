<?php

namespace App\Actions\Patients;

use App\Models\Patients\Patient;
use App\Models\Scheduling\Appointment;
use Illuminate\Support\Facades\DB;

/**
 * Makes a patient, and links the appointment they came for.
 */
class AddPatient
{
    /**
     * @param  array<string, string|null>  $details
     */
    public function handle(array $details, ?Appointment $appointment): Patient
    {
        return DB::transaction(function () use ($details, $appointment) {
            $patient = Patient::create($details);
            $appointment?->linkTo($patient);

            return $patient;
        });
    }
}
