<?php

namespace App\Http\Controllers\Practice;

use App\Actions\Patients\FindLikelyPatients;
use App\Http\Controllers\Controller;
use App\Models\Patients\Patient;
use App\Models\Scheduling\Appointment;
use App\Support\PracticeClock;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Which patient an appointment is of. Staff choose, at the first visit (docs/adr/0004).
 */
class AppointmentPatientController extends Controller
{
    public function edit(Appointment $appointment, FindLikelyPatients $likely): Response
    {
        return Inertia::render('practice/appointments/Patient', [
            'appointment' => [
                'id' => $appointment->id,
                'name' => $appointment->name,
                'moment' => PracticeClock::words($appointment->starts_at),
                'born' => $appointment->date_of_birth?->isoFormat('D MMMM YYYY'),
            ],
            'likely' => array_map(fn (array $match) => [...$match['patient']->line(), 'same' => $match['same']], $likely->handle($appointment)),
        ]);
    }

    public function update(Request $request, Appointment $appointment): RedirectResponse
    {
        $request->validate(['patient' => ['required', 'uuid', Rule::exists(Patient::class, 'id')]]);
        $patient = Patient::query()->whereKey($request->input('patient'))->firstOrFail();

        $appointment->linkTo($patient);
        Inertia::flash('toast', ['type' => 'success', 'message' => __('Appointment linked.')]);

        return to_route('practice.patients.show', $patient);
    }
}
