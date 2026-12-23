<?php

namespace App\Http\Controllers\Practice;

use App\Http\Controllers\Controller;
use App\Http\Requests\Practice\QuestionnaireRequest;
use App\Models\Intake\Questionnaire;
use App\Models\Scheduling\Service;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The practice's own questionnaires. A service says which one goes with it.
 */
class QuestionnaireController extends Controller
{
    public function index(): Response
    {
        $services = Service::query()->whereNotNull('questionnaire_id')->listed()->get()->groupBy('questionnaire_id');

        return Inertia::render('practice/questionnaires/Index', [
            'questionnaires' => Questionnaire::query()->listed()->get()->map(fn (Questionnaire $questionnaire) => [
                'id' => $questionnaire->id,
                'name' => $questionnaire->name,
                'questions' => $questionnaire->questions->count(),
                'services' => $services->get($questionnaire->id)?->map(fn (Service $service) => (string) $service->name) ?? [],
            ]),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('practice/questionnaires/Edit', ['mostQuestions' => Questionnaire::MOST_QUESTIONS]);
    }

    public function store(QuestionnaireRequest $request): RedirectResponse
    {
        Questionnaire::create($request->validated());

        return $this->saved();
    }

    public function edit(Questionnaire $questionnaire): Response
    {
        return Inertia::render('practice/questionnaires/Edit', [
            'questionnaire' => $questionnaire,
            'mostQuestions' => Questionnaire::MOST_QUESTIONS,
        ]);
    }

    public function update(QuestionnaireRequest $request, Questionnaire $questionnaire): RedirectResponse
    {
        $questionnaire->update($request->validated());

        return $this->saved();
    }

    private function saved(): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => __('Questionnaire saved.')]);

        return to_route('practice.questionnaires.index');
    }
}
