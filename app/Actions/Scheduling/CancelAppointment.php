<?php

namespace App\Actions\Scheduling;

use App\Enums\Scheduling\AppointmentChange;
use App\Enums\Scheduling\AppointmentStatus;
use App\Models\Scheduling\Appointment;

/**
 * Frees the time of an appointment. Final: a new wish is a new appointment.
 */
class CancelAppointment
{
    public function __construct(private readonly SaveAppointment $save) {}

    public function handle(Appointment $appointment): void
    {
        $this->save->handle($appointment->fill(['status' => AppointmentStatus::Cancelled]), AppointmentChange::Cancelled);
    }
}
