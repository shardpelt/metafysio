<?php

namespace App\Http\Controllers\Practice;

use App\Actions\Scheduling\FindOutsideHours;
use App\Actions\Scheduling\SaveOpeningHours;
use App\Http\Controllers\Controller;
use App\Http\Requests\Practice\OpeningHoursRequest;
use App\Http\Requests\Practice\PractitionerRequest;
use App\Models\Scheduling\Appointment;
use App\Models\Scheduling\OpeningHour;
use App\Models\Scheduling\TimeOff;
use App\Models\User;
use App\Support\PracticeClock;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * When a practitioner can be booked: the week, and on the same page the time off that goes before it.
 */
class OpeningHoursController extends Controller
{
    public function edit(PractitionerRequest $request, FindOutsideHours $find): Response
    {
        Gate::authorize('schedule', [$practitioner = $request->practitioner()]);
        $show = fn (CarbonImmutable $time) => PracticeClock::local($time)->isoFormat('ddd D MMM YYYY, HH:mm');

        return Inertia::render('practice/hours/Edit', [
            'practitioner' => $practitioner->id,
            'practitioners' => User::query()->treating()->get(['id', 'name'])->filter(fn (User $user) => Gate::allows('schedule', [$user]))->values(),
            'hours' => OpeningHour::query()->where('practitioner_id', $practitioner->id)->listed()->get(['weekday', 'opens_at', 'closes_at']),
            'outside' => $this->list($find->handle($practitioner)),
            'timeOff' => TimeOff::query()->of([$practitioner->id])->coming()->get()->map(fn (TimeOff $timeOff) => [
                'id' => $timeOff->id,
                'from' => $show($timeOff->starts_at),
                'until' => $show($timeOff->ends_at),
                'everyone' => $timeOff->practitioner_id === null,
                'note' => $timeOff->note,
                'inTheWay' => $this->list($timeOff->inTheWay()),
            ]),
        ]);
    }

    public function update(OpeningHoursRequest $request, SaveOpeningHours $save): RedirectResponse
    {
        Gate::authorize('schedule', [$practitioner = $request->practitioner()]);
        $save->handle($practitioner, $request->validated('hours', []));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Opening hours saved.')]);

        return to_route('practice.hours.edit', ['practitioner' => $practitioner]);
    }

    /**
     * @param  Collection<int, Appointment>  $appointments
     * @return list<array{id: string, moment: string, name: string}>
     */
    private function list(Collection $appointments): array
    {
        return array_values($appointments->map(fn (Appointment $appointment) => [
            'id' => $appointment->id,
            'moment' => PracticeClock::words($appointment->starts_at),
            'name' => $appointment->name,
        ])->all());
    }
}
