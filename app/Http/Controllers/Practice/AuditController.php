<?php

namespace App\Http\Controllers\Practice;

use App\Http\Controllers\Controller;
use App\Models\Dossier\Episode;
use App\Models\Intake\Intake;
use App\Models\Records\AuditLine;
use App\Support\PracticeClock;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Who opened or changed what, of everything, or of one appointment or patient.
 */
class AuditController extends Controller
{
    public function index(Request $request): Response
    {
        $request->validate(['appointment' => ['uuid'], 'patient' => ['uuid']]);

        return Inertia::render('practice/audit/Index', [
            'appointment' => $request->query('appointment'),
            'patient' => $request->query('patient'),
            'lines' => AuditLine::query()
                ->with('user')
                ->when($this->about($request), fn ($query, array $ids) => $query->about($ids))
                ->listed()
                ->simplePaginate(50)
                ->withQueryString()
                ->through(fn (AuditLine $line) => [
                    'id' => $line->id,
                    'moment' => PracticeClock::local($line->created_at)->isoFormat('D MMMM YYYY, LT'),
                    'who' => $line->user?->name,
                    'action' => $line->action->value,
                    'address' => $line->address,
                    'subject_type' => $line->subject_type,
                    'subject_id' => $line->subject_id,
                    'fields' => $line->fields,
                ]),
        ]);
    }

    /**
     * What the log is asked about, with what belongs to it. The visits of a patient have a log of their own.
     *
     * @return list<string>
     */
    private function about(Request $request): array
    {
        return array_values(array_filter([
            $appointment = $request->query('appointment'),
            ...Intake::query()->where('appointment_id', $appointment)->pluck('id'),
            $patient = $request->query('patient'),
            ...Episode::query()->where('patient_id', $patient)->pluck('id'),
        ]));
    }
}
