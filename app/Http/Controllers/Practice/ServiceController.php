<?php

namespace App\Http\Controllers\Practice;

use App\Actions\Scheduling\SaveService;
use App\Http\Controllers\Controller;
use App\Http\Requests\Practice\ServiceRequest;
use App\Models\Intake\Questionnaire;
use App\Models\Scheduling\Service;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The practice's own list of services. There is no delete: past appointments point to a service, so
 * one that is no longer offered is unpublished.
 */
class ServiceController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('practice/services/Index', [
            'services' => Service::query()->listed()->get(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('practice/services/Edit', [
            'practitioners' => User::query()->treating()->get(['id', 'name']),
            'mostQuestions' => Service::MOST_QUESTIONS,
            'questionnaires' => Questionnaire::query()->listed()->get(['id', 'name']),
        ]);
    }

    public function store(ServiceRequest $request, SaveService $save): RedirectResponse
    {
        $save->handle(new Service, $request->validated());

        return $this->saved();
    }

    public function edit(Service $service): Response
    {
        return Inertia::render('practice/services/Edit', [
            'service' => $service,
            'practitioners' => User::query()->treating()->get(['id', 'name']),
            'mostQuestions' => Service::MOST_QUESTIONS,
            'questionnaires' => Questionnaire::query()->listed()->get(['id', 'name']),
            'doneBy' => $service->practitioners()->pluck('users.id'),
        ]);
    }

    public function update(ServiceRequest $request, Service $service, SaveService $save): RedirectResponse
    {
        $save->handle($service, $request->validated());

        return $this->saved();
    }

    private function saved(): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => __('Service saved.')]);

        return to_route('practice.services.index');
    }
}
