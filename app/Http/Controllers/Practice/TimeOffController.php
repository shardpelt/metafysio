<?php

namespace App\Http\Controllers\Practice;

use App\Http\Controllers\Controller;
use App\Http\Requests\Practice\TimeOffRequest;
use App\Models\Scheduling\TimeOff;
use App\Support\PracticeClock;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

/**
 * Time off is shown on the page of the opening hours, and in the calendar.
 */
class TimeOffController extends Controller
{
    public function store(TimeOffRequest $request): RedirectResponse
    {
        $practitioner = $request->boolean('everyone') ? null : $request->practitioner();
        Gate::authorize('schedule', [$practitioner]);

        $timeOff = TimeOff::create([
            'practitioner_id' => $practitioner?->id,
            'starts_at' => PracticeClock::utc($request->validated('starts_at')),
            'ends_at' => PracticeClock::utc($request->validated('ends_at')),
            'note' => $request->validated('note'),
        ]);

        $booked = $timeOff->inTheWay()->count();

        return $booked === 0
            ? $this->done(__('Time off added.'))
            : $this->done(trans_choice('{1} Time off added, but one appointment is still booked then. Move or cancel it: it is on the page Opening hours.|[2,*] Time off added, but :count appointments are still booked then. Move or cancel them: they are on the page Opening hours.', $booked), 'warning');
    }

    public function destroy(TimeOff $timeOff): RedirectResponse
    {
        Gate::authorize('schedule', [$timeOff->practitioner]);
        $timeOff->delete();

        return $this->done(__('Time off removed.'));
    }

    private function done(string $message, string $type = 'success'): RedirectResponse
    {
        Inertia::flash('toast', ['type' => $type, 'message' => $message]);

        return back();
    }
}
