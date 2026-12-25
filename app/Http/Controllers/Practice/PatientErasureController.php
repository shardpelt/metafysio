<?php

namespace App\Http\Controllers\Practice;

use App\Actions\Records\EraseDossier;
use App\Enums\Scheduling\AppointmentStatus;
use App\Http\Controllers\Controller;
use App\Models\Contact\Message;
use App\Models\Patients\Patient;
use App\Models\Scheduling\Appointment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Erasing a whole dossier, when the patient asks for it. Nobody can undo it, so it has a page of its own that says
 * what goes and what would stay behind.
 */
class PatientErasureController extends Controller
{
    public function create(Patient $patient): Response
    {
        $lines = fn ($query) => $query->with(['service', 'practitioner', 'intake'])->latest('starts_at')->get()->map(fn (Appointment $appointment) => $appointment->line());

        return Inertia::render('practice/patients/Erase', [
            'patient' => $patient->line(),
            'count' => ['appointments' => $patient->appointments()->count(), 'episodes' => $patient->episodes()->count()],
            'coming' => $lines($patient->comingAppointments()),
            // Cancelled, and we gave up on the email that says so. Erased, they are off the list of Today too.
            'toCall' => $lines($patient->appointments()->where('status', AppointmentStatus::Cancelled)->where('awaits_cancel_mail', false)
                ->whereNotNull('mail_failed_at')->where('starts_at', '>', now())),
            // Booked with the same details, and never linked: they would stay.
            'unlinked' => $lines(Appointment::query()->whereNull('patient_id')->where(fn ($query) => $query
                ->where(fn ($same) => $same->whereRaw('unaccent(lower(name)) = unaccent(lower(?))', [$patient->name])->where('date_of_birth', $patient->date_of_birth))
                ->when($patient->email, fn ($query, string $email) => $query->orWhereRaw('lower(email) = lower(?)', [$email])))),
            // A message belongs to no patient, so it stays too.
            'messages' => Message::query()->whereIn(DB::raw('lower(reply_to)'), array_filter([Str::lower((string) $patient->email), $patient->phone]))->count(),
        ]);
    }

    public function store(Request $request, Patient $patient, EraseDossier $erase): RedirectResponse
    {
        $request->validate(['name' => ['required', Rule::in([$patient->name])]], ['name' => __('Type the name exactly as it is above.')]);

        abort_unless($erase->handle($patient, $request->user()), 409);
        Inertia::flash('toast', ['type' => 'success', 'message' => __('Dossier erased.')]);

        return to_route('practice.patients.index');
    }
}
