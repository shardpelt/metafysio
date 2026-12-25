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
        $this->save->handle($appointment->forceFill([
            'status' => AppointmentStatus::Cancelled,
            // In the same save, or a dossier could be erased in between, and the email with it.
            'awaits_cancel_mail' => $appointment->email && $appointment->starts_at->isFuture(),
        ]), AppointmentChange::Cancelled);
    }
}
