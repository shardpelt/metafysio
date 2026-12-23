<?php

namespace App\Actions\Scheduling;

use App\Enums\Scheduling\AppointmentChange;
use App\Enums\Scheduling\AppointmentStatus;
use App\Exceptions\TimeTaken;
use App\Models\Scheduling\Appointment;
use App\Models\Scheduling\Service;
use App\Models\User;
use Carbon\CarbonImmutable;

/**
 * Puts an appointment in the calendar. Length and price are copied from the service, so changing the service
 * later doesn't change what was agreed.
 */
class BookAppointment
{
    public function __construct(private readonly SaveAppointment $save) {}

    /**
     * @param  array<string, mixed>  $details  who comes, how to reach the booker, the answers, the language, and the ad that brought them
     *
     * @throws TimeTaken
     */
    public function handle(Service $service, User $practitioner, CarbonImmutable $startsAt, array $details): Appointment
    {
        return $this->save->handle(new Appointment([
            ...$details,
            'service_id' => $service->id,
            'practitioner_id' => $practitioner->id,
            'starts_at' => $startsAt->utc(),
            'ends_at' => $startsAt->utc()->addMinutes($service->minutes),
            'status' => AppointmentStatus::Booked,
            'price' => $service->price,
        ]), AppointmentChange::Booked);
    }
}
