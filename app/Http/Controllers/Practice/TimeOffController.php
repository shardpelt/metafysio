<?php

namespace App\Http\Controllers\Practice;

use App\Http\Controllers\Controller;
use App\Http\Requests\Practice\TimeOffRequest;
use App\Models\Scheduling\TimeOff;
use App\Support\PracticeClock;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

/**
 * Time off is shown on the page of the opening hours.
 */
class TimeOffController extends Controller
{
    public function store(TimeOffRequest $request): RedirectResponse
    {
        TimeOff::create([
            'starts_at' => PracticeClock::utc($request->validated('starts_at')),
            'ends_at' => PracticeClock::utc($request->validated('ends_at')),
            'note' => $request->validated('note'),
        ]);

        return $this->done(__('Time off added.'));
    }

    public function destroy(TimeOff $timeOff): RedirectResponse
    {
        $timeOff->delete();

        return $this->done(__('Time off removed.'));
    }

    private function done(string $message): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return to_route('practice.hours.edit');
    }
}
