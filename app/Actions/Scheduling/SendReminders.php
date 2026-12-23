<?php

namespace App\Actions\Scheduling;

use App\Enums\Scheduling\AppointmentStatus;
use App\Mail\AppointmentReminder;
use App\Models\Scheduling\Appointment;
use Illuminate\Support\Facades\Mail;

/**
 * Reminds people of their visit the day before. Runs every hour (bootstrap/app.php).
 */
class SendReminders
{
    public function handle(): void
    {
        $due = Appointment::query()
            ->where('status', AppointmentStatus::Booked)
            ->whereNotNull('email')
            ->where('starts_at', '>', now())
            ->where('starts_at', '<=', now()->addHours(config('practice.booking.remind_hours')))
            // One that was moved after its reminder needs a new one.
            ->where(fn ($query) => $query->whereNull('reminded_at')->orWhereColumn('reminded_at', '<', 'updated_at'))
            // Whoever booked or moved it in the last two days before the visit just got an email.
            ->whereRaw("updated_at < starts_at - interval '48 hours'")
            ->get();

        foreach ($due as $appointment) {
            Mail::queue(new AppointmentReminder($appointment)->locale($appointment->locale));
            $appointment->markReminded();
        }
    }
}
