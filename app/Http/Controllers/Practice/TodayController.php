<?php

namespace App\Http\Controllers\Practice;

use App\Actions\Scheduling\ReadCalendar;
use App\Enums\Scheduling\AppointmentStatus;
use App\Http\Controllers\Controller;
use App\Models\Contact\Message;
use App\Models\Scheduling\Appointment;
use App\Support\PracticeClock;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class TodayController extends Controller
{
    public function __invoke(Request $request, ReadCalendar $calendar): Response|RedirectResponse
    {
        if (Gate::denies('patients')) {
            return to_route('practice.texts.index');
        }

        return Inertia::render('practice/Today', [
            'date' => PracticeClock::now()->isoFormat('dddd D MMMM'),
            'appointments' => $calendar->handle($request->user(), PracticeClock::now()->startOfDay(), 1)[0]['appointments'],
            'messages' => Message::query()->count(),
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
