<?php

namespace App\Http\Controllers\Practice;

use App\Actions\Patients\AddPatient;
use App\Http\Controllers\Controller;
use App\Http\Requests\Practice\PatientRequest;
use App\Models\Patients\Patient;
use App\Models\Scheduling\Appointment;
use App\Support\PracticeClock;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PatientController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('practice/patients/Index', [
            'patients' => Patient::query()->listed()->simplePaginate(50)->through(fn (Patient $patient) => $patient->line()),
        ]);
    }

    /** A new one. "appointment" is the visit they came for: what was typed there is filled in. */
    public function create(Request $request): Response
    {
        $request->validate(['appointment' => ['uuid']]);
        $appointment = $request->filled('appointment') ? Appointment::query()->whereKey($request->query('appointment'))->firstOrFail() : null;

        return Inertia::render('practice/patients/Edit', [
            'appointment' => $appointment?->id,
            'person' => $appointment ? $this->person($appointment) : null,
        ]);
    }

    public function store(PatientRequest $request, AddPatient $add): RedirectResponse
    {
        return $this->saved($add->handle($request->person(), $request->appointment()), __('Patient added.'));
    }

    public function show(Patient $patient): Response
    {
        return Inertia::render('practice/patients/Show', [
            'patient' => [
                ...$patient->line(),
                'age' => (int) $patient->date_of_birth->diffInYears(PracticeClock::now()->toDateString()),
                'phone' => $patient->phone,
                'email' => $patient->email,
                'guardian_name' => $patient->guardian_name,
                'guardian_phone' => $patient->guardian_phone,
            ],
            'appointments' => $patient->appointments()->with(['service', 'practitioner', 'intake'])->latest('starts_at')->get()
                ->map(fn (Appointment $appointment) => [
                    'id' => $appointment->id,
                    'moment' => PracticeClock::local($appointment->starts_at)->isoFormat('D MMMM YYYY, LT'),
                    'service' => (string) $appointment->service->name,
                    'practitioner' => $appointment->practitioner->name,
                    'status' => $appointment->status->value,
                    'intake' => $appointment->intake !== null,
                    'ahead' => $appointment->starts_at->isFuture(),
                ]),
        ]);
    }

    public function edit(Patient $patient): Response
    {
        return Inertia::render('practice/patients/Edit', ['id' => $patient->id, 'person' => $this->person($patient)]);
    }

    public function update(PatientRequest $request, Patient $patient): RedirectResponse
    {
        $patient->update($request->person());

        return $this->saved($patient, __('Patient saved.'));
    }

    /** Only one that was made by mistake. Who has been here has a dossier, and that is erased another way. */
    public function destroy(Patient $patient): RedirectResponse
    {
        abort_if($patient->appointments()->exists(), 409);

        $patient->delete();
        Inertia::flash('toast', ['type' => 'success', 'message' => __('Patient removed.')]);

        return to_route('practice.patients.index');
    }

    /**
     * For the fields of the form, which are the same for both.
     *
     * @return array<string, string|null>
     */
    private function person(Patient|Appointment $person): array
    {
        return [
            ...$person->only(['name', 'phone', 'email', 'locale', 'guardian_name', 'guardian_phone']),
            'date_of_birth' => $person->date_of_birth?->toDateString(),
        ];
    }

    private function saved(Patient $patient, string $message): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return to_route('practice.patients.show', $patient);
    }
}
