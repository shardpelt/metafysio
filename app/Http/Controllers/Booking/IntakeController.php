<?php

namespace App\Http\Controllers\Booking;

use App\Http\Controllers\Controller;
use App\Http\Requests\Booking\IntakeRequest;
use App\Models\Scheduling\Appointment;
use App\Support\AppointmentLink;
use App\Support\Languages;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Arr;
use Illuminate\View\View;

/**
 * The questionnaire before a visit, behind the link of the appointment. Whoever has that link can fill it in, but
 * nobody can read it back there: a link gets forwarded, and an inbox is shared.
 */
class IntakeController extends Controller
{
    public function create(Appointment $appointment): View|RedirectResponse
    {
        if (! $appointment->awaitsIntake()) {
            return redirect()->to(AppointmentLink::to('show', $appointment, app()->getLocale()));
        }

        return view('site.booking.intake', [
            'questions' => $appointment->service->questionnaire?->questions,
            'languages' => Arr::mapWithKeys(Languages::codes(), fn (string $locale) => [$locale => AppointmentLink::to('intake', $appointment, $locale)]),
        ]);
    }

    public function store(IntakeRequest $request, Appointment $appointment): RedirectResponse
    {
        if ($appointment->awaitsIntake()) {
            // Two that arrive at once: the database keeps the first.
            $appointment->intake()->createOrFirst([], ['name' => $appointment->service->questionnaire?->name, 'answers' => $request->answers()]);
        }

        return redirect()->to(AppointmentLink::to('show', $appointment, app()->getLocale()))->with('answered', true);
    }
}
