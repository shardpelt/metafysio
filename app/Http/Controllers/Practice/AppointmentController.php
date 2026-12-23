<?php

namespace App\Http\Controllers\Practice;

use App\Actions\Scheduling\MoveAppointment;
use App\Enums\Scheduling\AppointmentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Practice\AppointmentTimeRequest;
use App\Models\Scheduling\Appointment;
use App\Support\PracticeClock;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class AppointmentController extends Controller
{
    public function show(Appointment $appointment): Response
    {
        $start = PracticeClock::local($appointment->starts_at);

        return Inertia::render('practice/appointments/Show', [
            'appointment' => [
                'id' => $appointment->id,
                'date' => $start->toDateString(),
                'moment' => $start->isoFormat('dddd D MMMM YYYY, LT'),
                'service' => (string) $appointment->service->name,
                'minutes' => $appointment->minutes(),
                'price' => $appointment->price,
                'status' => $appointment->status->value,
                'name' => $appointment->name,
                'date_of_birth' => $appointment->date_of_birth?->isoFormat('D MMMM YYYY'),
                'phone' => $appointment->phone,
                'email' => $appointment->email,
                'guardian_name' => $appointment->guardian_name,
                'guardian_phone' => $appointment->guardian_phone,
            ],
            'next' => array_column($appointment->nextStatuses(), 'value'),
        ]);
    }

    public function edit(Appointment $appointment): Response|RedirectResponse
    {
        if ($appointment->status !== AppointmentStatus::Booked) {
            return to_route('practice.appointments.show', $appointment);
        }

        $start = PracticeClock::local($appointment->starts_at);

        return Inertia::render('practice/appointments/Move', [
            'id' => $appointment->id,
            // Not "name": that is the app's, on every page.
            'person' => $appointment->name,
            'moment' => PracticeClock::words($appointment->starts_at),
            'date' => $start->toDateString(),
            'time' => $start->format('H:i'),
        ]);
    }

    /** To any time, also outside the opening hours: staff know what they do. Only an overlap is refused. */
    public function update(AppointmentTimeRequest $request, Appointment $appointment, MoveAppointment $move): RedirectResponse
    {
        abort_unless($appointment->status === AppointmentStatus::Booked, 409);

        $request->orTaken(fn () => $move->handle($appointment, $request->startsAt()));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Appointment moved.')]);

        return to_route('practice.appointments.show', $appointment);
    }
}
