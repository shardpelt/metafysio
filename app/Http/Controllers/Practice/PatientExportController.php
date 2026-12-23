<?php

namespace App\Http\Controllers\Practice;

use App\Http\Controllers\Controller;
use App\Models\Patients\Patient;
use App\Support\PracticeClock;
use Illuminate\Http\Response;

/**
 * Everything about one patient as a file, for the patient. One page of HTML: it opens on any phone or computer, with
 * nothing else needed, and prints.
 */
class PatientExportController extends Controller
{
    public function __invoke(Patient $patient): Response
    {
        $file = response()->view('dossier', [
            'patient' => $patient,
            'episodes' => $patient->episodes()->listed()->get(),
            'appointments' => $patient->appointments()->with(['service', 'practitioner', 'intake', 'episode.complaint'])->oldest('starts_at')->get(),
        ]);

        // The name says nothing about whose it is: files are left in download folders.
        return $file->header('Content-Disposition', 'attachment; filename="dossier-'.PracticeClock::now()->toDateString().'.html"');
    }
}
