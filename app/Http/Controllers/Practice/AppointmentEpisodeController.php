<?php

namespace App\Http\Controllers\Practice;

use App\Http\Controllers\Controller;
use App\Models\Dossier\Episode;
use App\Models\Scheduling\Appointment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

/**
 * Which episode of its patient a visit is part of.
 */
class AppointmentEpisodeController extends Controller
{
    public function update(Request $request, Appointment $appointment): RedirectResponse
    {
        abort_if($appointment->patient_id === null, 409);

        $request->validate(['episode' => ['nullable', 'uuid', Rule::exists(Episode::class, 'id')->where('patient_id', $appointment->patient_id)]]);

        $appointment->putIn(Episode::query()->whereKey($request->input('episode'))->first());
        Inertia::flash('toast', ['type' => 'success', 'message' => __('Appointment saved.')]);

        return to_route('practice.appointments.show', $appointment);
    }
}
