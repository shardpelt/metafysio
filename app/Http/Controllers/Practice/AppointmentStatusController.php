<?php

namespace App\Http\Controllers\Practice;

use App\Actions\Scheduling\CancelAppointment;
use App\Enums\Scheduling\AppointmentStatus;
use App\Http\Controllers\Controller;
use App\Models\Scheduling\Appointment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

/**
 * What became of an appointment: attended, missed, cancelled, or booked again after a mistake.
 */
class AppointmentStatusController extends Controller
{
    public function update(Request $request, Appointment $appointment, CancelAppointment $cancel): RedirectResponse
    {
        $request->validate(['status' => ['required', Rule::enum(AppointmentStatus::class)]]);
        $status = $request->enum('status', AppointmentStatus::class);

        abort_unless(in_array($status, $appointment->nextStatuses(), true), 409);

        if ($status === AppointmentStatus::Cancelled) {
            $cancel->handle($appointment);
        } else {
            $appointment->update(['status' => $status]);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Appointment saved.')]);

        return to_route('practice.appointments.show', $appointment);
    }
}
