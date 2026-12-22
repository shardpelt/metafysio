<?php

namespace App\Http\Controllers\Practice;

use App\Http\Controllers\Controller;
use App\Http\Requests\Practice\ServiceRequest;
use App\Models\Scheduling\Service;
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
        return Inertia::render('practice/services/Edit');
    }

    public function store(ServiceRequest $request): RedirectResponse
    {
        Service::create($request->validated());

        return $this->saved();
    }

    public function edit(Service $service): Response
    {
        return Inertia::render('practice/services/Edit', ['service' => $service]);
    }

    public function update(ServiceRequest $request, Service $service): RedirectResponse
    {
        $service->update($request->validated());

        return $this->saved();
    }

    private function saved(): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => __('Service saved.')]);

        return to_route('practice.services.index');
    }
}
