<?php

namespace App\Actions\Scheduling;

use App\Enums\Scheduling\AppointmentStatus;
use App\Exceptions\TimeTaken;
use App\Models\Scheduling\Appointment;
use App\Models\Scheduling\Service;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * Puts an appointment in the calendar. Length and price are copied from the service, so changing the service
 * later doesn't change what was agreed.
 */
class BookAppointment
{
    /** PostgreSQL's code for an exclusion constraint that is broken. */
    private const string OVERLAP = '23P01';

    /**
     * @param  array<string, string>  $details  who comes, how to reach the booker, and the language
     *
     * @throws TimeTaken
     */
    public function handle(Service $service, CarbonImmutable $startsAt, array $details): Appointment
    {
        try {
            // In a transaction of its own, so that a refusal leaves one around it usable.
            return DB::transaction(fn () => Appointment::create([
                ...$details,
                'service_id' => $service->id,
                'starts_at' => $startsAt->utc(),
                'ends_at' => $startsAt->utc()->addMinutes($service->minutes),
                'status' => AppointmentStatus::Booked,
                'price' => $service->price,
            ]));
        } catch (QueryException $e) {
            throw $e->getCode() === self::OVERLAP ? new TimeTaken(previous: $e) : $e;
        }
    }
}
