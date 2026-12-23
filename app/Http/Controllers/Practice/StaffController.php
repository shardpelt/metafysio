<?php

namespace App\Http\Controllers\Practice;

use App\Actions\Staff\SaveStaff;
use App\Http\Controllers\Controller;
use App\Http\Requests\Practice\StaffRequest;
use App\Models\Scheduling\Appointment;
use App\Models\Scheduling\Service;
use App\Models\User;
use App\Support\PracticeClock;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Collection;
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
        return Inertia::render('practice/staff/Edit', ['services' => $this->services()]);
    }

    public function store(StaffRequest $request, SaveStaff $save): RedirectResponse
    {
        $save->handle(new User, $request->validated());

        return $this->done(__('Login made. An email tells them how to choose a password.'));
    }

    public function edit(User $staff): Response
    {
        return Inertia::render('practice/staff/Edit', [
            'staff' => $this->fields($staff),
            'services' => $this->services(),
            'does' => $staff->services()->pluck('services.id'),
            'leftBehind' => $this->leftBehind($staff)->get()->map(fn (Appointment $appointment) => [
                'id' => $appointment->id,
                'moment' => PracticeClock::words($appointment->starts_at),
                'name' => $appointment->name,
            ]),
        ]);
    }

    public function update(StaffRequest $request, User $staff, SaveStaff $save): RedirectResponse
    {
        $save->handle($staff, $request->validated());

        return $this->done(__('Login saved.'), $staff);
    }

    /**
     * @return Collection<int, array{id: string, name: string}>
     */
    private function services(): Collection
    {
        return Service::query()->listed()->get()->map(fn (Service $service) => ['id' => $service->id, 'name' => (string) $service->name])->toBase();
    }

    /**
     * @return array<string, mixed>
     */
    private function fields(User $staff): array
    {
        return $staff->only(['id', 'name', 'email', 'role', 'is_active']);
    }

    /**
     * What is still booked with someone who doesn't treat any more.
     *
     * @return HasMany<Appointment, User>
     */
    private function leftBehind(User $staff): HasMany
    {
        return $staff->comingAppointments()->whereNotIn('practitioner_id', User::query()->treating()->select('id'));
    }

    private function done(string $message, ?User $staff = null): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return $staff && $this->leftBehind($staff)->exists()
            ? to_route('practice.staff.edit', $staff)
            : to_route('practice.staff.index');
    }
}
