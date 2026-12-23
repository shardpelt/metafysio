<?php

namespace App\Http\Controllers\Practice;

use App\Actions\Scheduling\BookAppointment;
use App\Actions\Scheduling\MoveAppointment;
use App\Enums\Scheduling\AppointmentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Practice\AppointmentRequest;
use App\Http\Requests\Practice\AppointmentTimeRequest;
use App\Models\Dossier\Episode;
use App\Models\Patients\Patient;
use App\Models\Scheduling\Appointment;
use App\Models\Scheduling\Service;
use App\Models\User;
use App\Support\PracticeClock;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AppointmentController extends Controller
{
    /**
     * A new one. "from" is an appointment of the same person: their next visit, a week later at the same time.
     * "patient" is someone who was here before.
     */
    public function create(Request $request): Response
    {
        $request->validate(['from' => ['uuid'], 'patient' => ['uuid']]);
        $from = $request->filled('from') ? Appointment::query()->whereKey($request->query('from'))->firstOrFail() : null;
        $patient = $from->patient ?? ($request->filled('patient') ? Patient::query()->whereKey($request->query('patient'))->firstOrFail() : null);
        // What is known of the patient is newer than what was typed for a visit.
        $person = $patient ?? $from;
        $start = $from ? PracticeClock::local($from->starts_at)->addWeek() : null;

        // After a visit of long ago: the first such day that is still to come.
        while ($start?->isPast()) {
            $start = $start->addWeek();
        }

        return Inertia::render('practice/appointments/Create', [
            'services' => Service::query()->listed()->get()->map(fn (Service $service) => [
                'id' => $service->id,
                'name' => (string) $service->name,
                'minutes' => $service->minutes,
            ]),
            'practitioners' => User::query()->treating()->get(['id', 'name']),
            'practitioner' => $from->practitioner_id ?? ($request->integer('practitioner') ?: $request->user()->id),
            'proposal' => $person ? [
                'patient_id' => $patient?->id,
                // The next visit is usually for the same thing, until that is closed.
                'episode_id' => $from?->episode?->closed_on === null ? $from?->episode_id : null,
                'service_id' => $from?->service_id,
                'date' => $start?->toDateString(),
                'time' => $start?->format('H:i'),
                'name' => $person->name,
                'phone' => $person->phone,
                'email' => $person->email,
                'locale' => $person->locale,
                'date_of_birth' => $person->date_of_birth?->toDateString(),
                'guardian_name' => $person->guardian_name,
                'guardian_phone' => $person->guardian_phone,
            ] : null,
        ]);
    }

    public function store(AppointmentRequest $request, BookAppointment $book): RedirectResponse
    {
        $service = Service::query()->whereKey($request->validated('service_id'))->firstOrFail();
        $appointment = $request->orTaken(fn () => $book->handle($service, $request->practitioner(), $request->startsAt(), [...$request->person(), ...$request->safe(['patient_id', 'episode_id'])]));

        return $this->saved($appointment, __('Appointment made.'));
    }

    public function show(Appointment $appointment): Response
    {
        $start = PracticeClock::local($appointment->starts_at);

        return Inertia::render('practice/appointments/Show', [
            'appointment' => [
                'id' => $appointment->id,
                'seen' => $appointment->version(),
                'date' => $start->toDateString(),
                'moment' => $start->isoFormat('dddd D MMMM YYYY, LT'),
                'service' => (string) $appointment->service->name,
                'minutes' => $appointment->minutes(),
                'practitioner' => $appointment->practitioner->name,
                'price' => $appointment->price,
                'status' => $appointment->status->value,
                'name' => $appointment->name,
                'date_of_birth' => $appointment->date_of_birth?->isoFormat('D MMMM YYYY'),
                'phone' => $appointment->phone,
                'email' => $appointment->email,
                'guardian_name' => $appointment->guardian_name,
                'guardian_phone' => $appointment->guardian_phone,
                'answers' => $appointment->answers ?? [],
            ],
            'patient' => $appointment->patient?->line(),
            'episodes' => $appointment->patient?->episodes()->listed()->get()->map(fn (Episode $episode) => $episode->line()) ?? [],
            'episode' => $appointment->episode_id,
            'intake' => $appointment->intake ? [
                'name' => $appointment->intake->name,
                'moment' => PracticeClock::local($appointment->intake->created_at)->isoFormat('D MMMM YYYY, LT'),
                'answers' => $appointment->intake->answers,
            ] : null,
            'awaitsIntake' => $appointment->awaitsIntake(),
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
            'seen' => $appointment->version(),
            // Not "name": that is the app's, on every page.
            'person' => $appointment->name,
            'moment' => PracticeClock::words($appointment->starts_at),
            'date' => $start->toDateString(),
            'time' => $start->format('H:i'),
            'practitioner' => $appointment->practitioner_id,
            'practitioners' => User::query()->treating()->get(['id', 'name']),
        ]);
    }

    /** To any time, also outside the opening hours: staff know what they do. Only an overlap is refused. */
    public function update(AppointmentTimeRequest $request, Appointment $appointment, MoveAppointment $move): RedirectResponse
    {
        abort_unless($appointment->status === AppointmentStatus::Booked, 409);

        $request->orTaken(fn () => $move->handle($appointment, $request->startsAt(), $request->has('practitioner') ? $request->practitioner() : null));

        return $this->saved($appointment, __('Appointment moved.'));
    }

    private function saved(Appointment $appointment, string $message): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return to_route('practice.appointments.show', $appointment);
    }
}
