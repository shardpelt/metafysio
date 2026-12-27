<?php

namespace App\Http\Controllers\Practice;

use App\Actions\Dossier\OpenEpisode;
use App\Actions\Records\RemoveEpisode;
use App\Enums\Dossier\Region;
use App\Http\Controllers\Controller;
use App\Http\Requests\Practice\EpisodeRequest;
use App\Models\Dossier\Complaint;
use App\Models\Dossier\Episode;
use App\Models\Patients\Patient;
use App\Models\Scheduling\Appointment;
use App\Support\PracticeClock;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class EpisodeController extends Controller
{
    /** A new one. "appointment" is the visit it is opened at. */
    public function create(Request $request, Patient $patient): Response
    {
        $request->validate(['appointment' => ['uuid']]);
        $visit = $request->filled('appointment') ? $patient->appointments()->whereKey($request->query('appointment'))->firstOrFail() : null;

        return $this->form($patient, [
            'appointment' => $visit?->id,
            'day' => ($visit ? PracticeClock::local($visit->starts_at) : PracticeClock::now())->toDateString(),
        ]);
    }

    public function store(EpisodeRequest $request, Patient $patient, OpenEpisode $open): RedirectResponse
    {
        return $this->saved($open->handle($patient, $request->details(), $request->appointment()), __('Episode opened.'));
    }

    public function show(Episode $episode): Response
    {
        $episode = Episode::query()->listed()->with('patient')->findOrFail($episode->id);

        return Inertia::render('practice/episodes/Show', [
            'patient' => $episode->patient->line(),
            'episode' => [...$episode->line(), ...$episode->only(['diagnosis', 'referral'])],
            'appointments' => $episode->appointments()->with(['service', 'practitioner', 'intake'])->latest('starts_at')->get()
                ->map(fn (Appointment $appointment) => $appointment->line()),
        ]);
    }

    public function edit(Episode $episode): Response
    {
        return $this->form($episode->patient, [
            'episode' => [
                ...$episode->only(['id', 'complaint_id', 'diagnosis', 'referral', 'approved_visits', 'side']),
                'opened_on' => $episode->opened_on->toDateString(),
                'closed_on' => $episode->closed_on?->toDateString(),
            ],
        ], $episode->complaint_id);
    }

    public function update(EpisodeRequest $request, Episode $episode): RedirectResponse
    {
        $episode->update($request->details());

        return $this->saved($episode, __('Episode saved.'));
    }

    /** Only one that was opened by mistake: nobody was treated in it. */
    public function destroy(Request $request, Episode $episode, RemoveEpisode $remove): RedirectResponse
    {
        abort_if($episode->appointments()->exists(), 409);

        $remove->handle($episode, $request->user());
        Inertia::flash('toast', ['type' => 'success', 'message' => __('Episode removed.')]);

        return to_route('practice.patients.show', $episode->patient_id);
    }

    /**
     * @param  array<string, mixed>  $props
     * @param  string|null  $chosen  the complaint it has, which may be hidden by now
     */
    private function form(Patient $patient, array $props, ?string $chosen = null): Response
    {
        return Inertia::render('practice/episodes/Edit', [
            'patient' => $patient->line(),
            'regions' => Region::cases(),
            // The most common in this practice first: counted from its own dossiers, nothing to keep up by hand.
            'complaints' => Complaint::query()
                ->orderByDesc(Episode::query()->selectRaw('count(*)')->whereColumn('complaint_id', 'complaints.id'))
                ->listed()
                ->where(fn ($query) => $query->where('is_hidden', false)->orWhere('id', $chosen))
                ->get(['id', 'region', 'name']),
            ...$props,
        ]);
    }

    private function saved(Episode $episode, string $message): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return to_route('practice.episodes.show', $episode);
    }
}
