<?php

namespace App\Http\Controllers\Practice;

use App\Actions\Scheduling\BookAppointment;
use App\Actions\Scheduling\MoveAppointment;
use App\Enums\Scheduling\AppointmentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Practice\AppointmentRequest;
use App\Http\Requests\Practice\AppointmentTimeRequest;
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
     */
    public function create(Request $request): Response
    {
        $request->validate(['from' => ['uuid']]);
        $from = $request->filled('from') ? Appointment::query()->whereKey($request->query('from'))->firstOrFail() : null;
        $start = $from ? PracticeClock::local($from->starts_at)->addWeek() : null;

        return Inertia::render('practice/appointments/Create', [
            'services' => Service::query()->listed()->get()->map(fn (Service $service) => [
                'id' => $service->id,
                'name' => (string) $service->name,
                'minutes' => $service->minutes,
            ]),
            'practitioners' => User::query()->treating()->get(['id', 'name']),
            'practitioner' => $from->practitioner_id ?? ($request->integer('practitioner') ?: $request->user()->id),
            'proposal' => $from ? [
                'service_id' => $from->service_id,
                'date' => $start->toDateString(),
                'time' => $start->format('H:i'),
                'name' => $from->name,
                'phone' => $from->phone,
                'email' => $from->email,
                'locale' => $from->locale,
                'date_of_birth' => $from->date_of_birth?->toDateString(),
                'guardian_name' => $from->guardian_name,
                'guardian_phone' => $from->guardian_phone,
            ] : null,
        ]);
    }

    public function store(AppointmentRequest $request, BookAppointment $book): RedirectResponse
    {
        $service = Service::query()->whereKey($request->validated('service_id'))->firstOrFail();
        $appointment = $request->orTaken(fn () => $book->handle($service, $request->practitioner(), $request->startsAt(), $request->person()));

        return $this->saved($appointment, __('Appointment made.'));
    }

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
