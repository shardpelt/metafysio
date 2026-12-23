<?php

namespace App\Http\Controllers\Practice;

use App\Actions\Scheduling\ReadCalendar;
use App\Enums\Scheduling\AppointmentStatus;
use App\Http\Controllers\Controller;
use App\Models\Contact\Message;
use App\Models\Scheduling\Appointment;
use App\Models\User;
use App\Support\PracticeClock;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class TodayController extends Controller
{
    public function __invoke(Request $request, ReadCalendar $calendar): Response|RedirectResponse
    {
        if (Gate::denies('patients')) {
            return to_route('practice.texts.index');
        }

        return Inertia::render('practice/Today', [
            'date' => PracticeClock::now()->isoFormat('dddd D MMMM'),
            'appointments' => $calendar->handle($request->user(), PracticeClock::now()->startOfDay(), 1)[0]['appointments'],
            'next' => $this->next($request->user()),
            'messages' => Message::query()->count(),
            'toCall' => Appointment::query()
                ->whereNotNull('mail_failed_at')
                ->where('starts_at', '>', now())
                ->orderBy('starts_at')
                ->get()
                ->map(fn (Appointment $appointment) => [
                    'id' => $appointment->id,
                    'moment' => PracticeClock::words($appointment->starts_at),
                    'cancelled' => $appointment->status === AppointmentStatus::Cancelled,
                    'name' => $appointment->name,
                    'phone' => $appointment->phone,
                ]),
        ]);
    }

    /**
     * Who is being treated now or comes next today, until staff say that they came or didn't.
     *
     * @return array<string, mixed>|null
     */
    private function next(User $practitioner): ?array
    {
        $appointment = $practitioner->appointments()
            ->with(['service', 'patient', 'episode' => fn ($query) => $query->listed(), 'intake'])
            ->where('status', AppointmentStatus::Booked)
            ->where('ends_at', '>', now())
            ->where('starts_at', '<', PracticeClock::now()->endOfDay()->utc())
            ->orderBy('starts_at')
            ->first();

        return $appointment ? [
            'id' => $appointment->id,
            'time' => PracticeClock::local($appointment->starts_at)->isoFormat('LT'),
            'now' => $appointment->starts_at->isPast(),
            'name' => $appointment->name,
            'service' => (string) $appointment->service->name,
            'patient' => $appointment->patient_id,
            'episode' => $appointment->episode?->line(),
            'intake' => $appointment->intake !== null,
        ] : null;
    }
}
