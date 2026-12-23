<?php

namespace App\Http\Controllers\Practice;

use App\Actions\Scheduling\SaveOpeningHours;
use App\Http\Controllers\Controller;
use App\Http\Requests\Practice\OpeningHoursRequest;
use App\Models\Scheduling\Appointment;
use App\Models\Scheduling\OpeningHour;
use App\Models\Scheduling\TimeOff;
use App\Support\PracticeClock;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * When the practice can be booked: the week, and on the same page the time off that goes before it.
 */
class OpeningHoursController extends Controller
{
    public function edit(): Response
    {
        $show = fn (CarbonImmutable $time) => PracticeClock::local($time)->isoFormat('ddd D MMM YYYY, HH:mm');

        return Inertia::render('practice/hours/Edit', [
            'hours' => OpeningHour::query()->listed()->get(['weekday', 'opens_at', 'closes_at']),
            'timeOff' => TimeOff::query()->coming()->get()->map(fn (TimeOff $timeOff) => [
                'id' => $timeOff->id,
                'from' => $show($timeOff->starts_at),
                'until' => $show($timeOff->ends_at),
                'note' => $timeOff->note,
                'inTheWay' => $timeOff->inTheWay()->map(fn (Appointment $appointment) => [
                    'id' => $appointment->id,
                    'moment' => PracticeClock::words($appointment->starts_at),
                    'name' => $appointment->name,
                ]),
            ]),
        ]);
    }

    public function update(OpeningHoursRequest $request, SaveOpeningHours $save): RedirectResponse
    {
        $save->handle($request->validated('hours', []));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Opening hours saved.')]);

        return to_route('practice.hours.edit');
    }
}
