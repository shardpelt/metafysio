<?php

namespace App\Actions\Patients;

use App\Models\Patients\Patient;
use App\Models\Scheduling\Appointment;
use Illuminate\Support\Str;

/**
 * Who an appointment may be for. A suggestion for staff, who choose: a family shares a phone, and anyone can type
 * anyone's name (docs/adr/0004).
 */
class FindLikelyPatients
{
    /**
     * @return list<array{patient: Patient, same: list<string>}> what most is the same of comes first
     */
    public function handle(Appointment $appointment): array
    {
        $found = [];

        foreach ([
            'name' => ['unaccent(lower(name)) = unaccent(lower(?))', $appointment->name],
            'date of birth' => ['date_of_birth = ?', $appointment->date_of_birth?->toDateString()],
            // Without the country, which one person types and another doesn't.
            'phone' => ["right(regexp_replace(phone, '\D', '', 'g'), 7) = ?", substr(Str::numbers($appointment->phone ?? ''), -7)],
            'email' => ['lower(email) = lower(?)', $appointment->email],
        ] as $what => [$sql, $value]) {
            if (blank($value)) {
                continue;
            }

            foreach (Patient::query()->whereRaw($sql, [$value])->whereKeyNot($appointment->patient_id)->listed()->limit(20)->get() as $patient) {
                $found[$patient->id]['patient'] = $patient;
                $found[$patient->id]['same'][] = $what;
            }
        }

        usort($found, fn (array $one, array $other) => count($other['same']) <=> count($one['same']));

        return array_slice($found, 0, 5);
    }
}
