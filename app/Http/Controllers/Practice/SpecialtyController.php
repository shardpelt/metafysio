<?php

namespace App\Http\Controllers\Practice;

use App\Http\Controllers\Controller;
use App\Http\Requests\Practice\SpecialtyRequest;
use App\Models\Content\Specialty;
use App\Models\Scheduling\Service;
use App\Support\Languages;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * What the practice treats, one page of the site for each. There is no delete: an ad may still point to
 * the page, so one that is no longer offered is unpublished.
 */
class SpecialtyController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('practice/specialties/Index', [
            'specialties' => Specialty::query()->listed()->get(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('practice/specialties/Edit', [
            'services' => Service::query()->listed()->get(),
            'position' => Specialty::query()->count() + 1,
        ]);
    }

    public function store(SpecialtyRequest $request): RedirectResponse
    {
        Specialty::create($request->validated());

        return $this->saved();
    }

    public function edit(Specialty $specialty): Response
    {
        return Inertia::render('practice/specialties/Edit', [
            'specialty' => $specialty,
            'services' => Service::query()->listed()->get(),
            'addresses' => array_map(
                fn (string $locale) => route('site.specialties.show', ['locale' => $locale, 'specialty' => $specialty]),
                Languages::codes(),
            ),
        ]);
    }

    public function update(SpecialtyRequest $request, Specialty $specialty): RedirectResponse
    {
        $specialty->update($request->validated());

        return $this->saved();
    }

    private function saved(): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => __('Specialty saved.')]);

        return to_route('practice.specialties.index');
    }
}
