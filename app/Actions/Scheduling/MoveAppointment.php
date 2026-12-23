<?php

namespace App\Actions\Scheduling;

use App\Enums\Scheduling\AppointmentChange;
use App\Exceptions\TimeTaken;
use App\Models\Scheduling\Appointment;
use Carbon\CarbonImmutable;

/**
 * Puts an appointment at another time. It keeps its length and price, also when the service changed.
 */
class MoveAppointment
{
    public function __construct(private readonly SaveAppointment $save) {}

    /**
     * @throws TimeTaken
     */
    public function handle(Appointment $appointment, CarbonImmutable $startsAt): void
    {
        $this->save->handle($appointment->fill([
            'starts_at' => $startsAt->utc(),
            'ends_at' => $startsAt->utc()->addMinutes($appointment->minutes()),
        ]), AppointmentChange::Moved);
    }
}
