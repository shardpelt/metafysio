<?php

namespace App\Http\Controllers\Practice;

use App\Enums\Scheduling\AppointmentStatus;
use App\Http\Controllers\Controller;
use App\Models\Scheduling\Appointment;
use App\Support\PracticeClock;
use Inertia\Inertia;
use Inertia\Response;

class TodayController extends Controller
{
    public function __invoke(): Response
    {
        return Inertia::render('practice/Today', [
            'date' => PracticeClock::now()->isoFormat('dddd D MMMM'),
            'toCall' => Appointment::query()
                ->whereNotNull('mail_failed_at')
                ->where('starts_at', '>', now())
                ->orderBy('starts_at')
                ->get()
                ->map(fn (Appointment $appointment) => [
                    'id' => $appointment->id,
                    'moment' => PracticeClock::words($appointment->starts_at),
                    'cancelled' => $appointment->status === AppointmentStatus::Cancelled,
                    'name' => $appointment->name,
                    'phone' => $appointment->phone,
                ]),
        ]);
    }
}
