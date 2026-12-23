<?php

namespace App\Http\Controllers\Practice;

use App\Enums\Dossier\Region;
use App\Http\Controllers\Controller;
use App\Http\Requests\Practice\ComplaintRequest;
use App\Models\Dossier\Complaint;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The practice's own list of complaints. There is no delete: dossiers point to one, so one that is no longer used is
 * hidden.
 */
class ComplaintController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('practice/complaints/Index', [
            'regions' => Region::cases(),
            'complaints' => Complaint::query()->listed()->get(['id', 'region', 'name', 'is_hidden']),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('practice/complaints/Edit', ['regions' => Region::cases()]);
    }

    public function store(ComplaintRequest $request): RedirectResponse
    {
        Complaint::create($request->validated());

        return $this->saved();
    }

    public function edit(Complaint $complaint): Response
    {
        return Inertia::render('practice/complaints/Edit', ['regions' => Region::cases(), 'complaint' => $complaint]);
    }

    public function update(ComplaintRequest $request, Complaint $complaint): RedirectResponse
    {
        $complaint->update($request->validated());

        return $this->saved();
    }

    private function saved(): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => __('Complaint saved.')]);

        return to_route('practice.complaints.index');
    }
}
