<?php

namespace App\Http\Controllers\Practice;

use App\Http\Controllers\Controller;
use App\Http\Requests\Practice\ExtraHoursRequest;
use App\Models\Scheduling\ExtraHours;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

/**
 * Extra hours are shown in the month of the calendar.
 */
class ExtraHoursController extends Controller
{
    public function store(ExtraHoursRequest $request): RedirectResponse
    {
        Gate::authorize('schedule', [$practitioner = $request->practitioner()]);

        // The same start again changes the end, so a second tap adds nothing.
        $practitioner->extraHours()->updateOrCreate(
            $request->safe(['date', 'opens_at']),
            $request->safe(['closes_at']),
        );

        return $this->done(__('Extra hours added.'));
    }

    public function destroy(ExtraHours $extraHours): RedirectResponse
    {
        Gate::authorize('schedule', [User::query()->findOrFail($extraHours->practitioner_id)]);
        $extraHours->delete();

        return $this->done(__('Extra hours removed.'));
    }

    private function done(string $message): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return back();
    }
}
