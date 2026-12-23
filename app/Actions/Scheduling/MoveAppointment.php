<?php

namespace App\Actions\Scheduling;

use App\Enums\Scheduling\AppointmentChange;
use App\Exceptions\TimeTaken;
use App\Models\Scheduling\Appointment;
use App\Models\User;
use Carbon\CarbonImmutable;

/**
 * Puts an appointment at another time, or with another practitioner. It keeps its length and price, also when the service changed.
 */
class MoveAppointment
{
    public function __construct(private readonly SaveAppointment $save) {}

    /**
     * @param  User|null  $practitioner  only when someone else takes it over
     *
     * @throws TimeTaken
     */
    public function handle(Appointment $appointment, CarbonImmutable $startsAt, ?User $practitioner = null): void
    {
        $this->save->handle($appointment->fill([
            'practitioner_id' => $practitioner->id ?? $appointment->practitioner_id,
            'starts_at' => $startsAt->utc(),
            'ends_at' => $startsAt->utc()->addMinutes($appointment->minutes()),
        ]), AppointmentChange::Moved);
    }
}
