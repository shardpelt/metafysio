<?php

namespace App\Actions\Scheduling;

use App\Models\Scheduling\Appointment;
use App\Models\User;
use App\Support\PracticeClock;
use Illuminate\Database\Eloquent\Collection;

/**
 * Coming appointments at a time that the practitioner isn't there. After a change of the hours they keep their
 * time; someone decides what happens with each.
 */
class FindOutsideHours
{
    public function __construct(private readonly ReadOpenHours $readOpenHours) {}

    /**
     * @return Collection<int, Appointment>
     */
    public function handle(User $practitioner): Collection
    {
        $coming = $practitioner->comingAppointments()->get();

        if ($coming->isEmpty()) {
            return $coming;
        }

        $first = PracticeClock::local($coming->first()->starts_at)->startOfDay();
        $days = (int) $first->diffInDays(PracticeClock::local($coming->last()->starts_at)->startOfDay()) + 1;
        $open = $this->readOpenHours->handle(new Collection([$practitioner]), $first, $days)[$practitioner->id];

        return $coming->reject(fn (Appointment $appointment) => array_any(
            $open[PracticeClock::local($appointment->starts_at)->toDateString()],
            fn (array $stretch) => $appointment->starts_at >= $stretch[0] && $appointment->ends_at <= $stretch[1],
        ));
    }
}
