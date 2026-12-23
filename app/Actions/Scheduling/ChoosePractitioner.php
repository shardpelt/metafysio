<?php

namespace App\Actions\Scheduling;

use App\Models\User;
use App\Support\PracticeClock;
use Carbon\CarbonImmutable;

/**
 * Who gets an appointment when the booker doesn't mind: whoever has the fewest that day.
 */
class ChoosePractitioner
{
    /**
     * @param  non-empty-list<int>  $free  the ids of who could take it
     */
    public function handle(array $free, CarbonImmutable $startsAt): User
    {
        $day = PracticeClock::local($startsAt)->startOfDay();

        return User::query()
            ->whereKey($free)
            ->withCount(['appointments' => fn ($query) => $query->standing()
                ->where('starts_at', '>=', $day->utc())
                ->where('starts_at', '<', $day->addDay()->utc())])
            ->orderBy('appointments_count')
            ->orderBy('id')
            ->firstOrFail();
    }
}
