<?php

namespace App\Http\Controllers\Practice;

use App\Actions\Staff\AddStaff;
use App\Http\Controllers\Controller;
use App\Http\Requests\Practice\StaffRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Who can log in, and what they may open. There is no delete: whoever leaves is switched off.
 */
class StaffController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('practice/staff/Index', [
            'staff' => User::query()->orderByDesc('is_active')->orderBy('id')->get()->map(fn (User $staff) => [
                ...$this->fields($staff),
                'is_ready' => $staff->hasEnabledTwoFactorAuthentication(),
            ]),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('practice/staff/Edit');
    }

    public function store(StaffRequest $request, AddStaff $add): RedirectResponse
    {
        $add->handle($request->validated());

        return $this->done(__('Login made. An email tells them how to choose a password.'));
    }

    public function edit(User $staff): Response
    {
        return Inertia::render('practice/staff/Edit', ['staff' => $this->fields($staff)]);
    }

    public function update(StaffRequest $request, User $staff): RedirectResponse
    {
        $staff->update($request->validated());

        return $this->done(__('Login saved.'));
    }

    /**
     * @return array<string, mixed>
     */
    private function fields(User $staff): array
    {
        return $staff->only(['id', 'name', 'email', 'role', 'is_active']);
    }

    private function done(string $message): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return to_route('practice.staff.index');
    }
}
