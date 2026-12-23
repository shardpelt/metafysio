<?php

namespace App\Http\Controllers\Booking;

use App\Enums\Scheduling\AppointmentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Booking\VisitsLinkRequest;
use App\Mail\VisitsLink;
use App\Models\Scheduling\Appointment;
use App\Support\VisitorLogin;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Mail;

/**
 * Someone's own visits: all that were booked with their email address, coming and past. Until they prove that it is
 * theirs, the page asks for it.
 */
class VisitsController extends Controller
{
    public function index(Request $request): Response
    {
        $email = $request->session()->get(VisitorLogin::SESSION);

        if ($email === null) {
            return response()->view('site.booking.visits-link');
        }

        [$coming, $earlier] = Appointment::query()->bookedWith($email)->where('status', '!=', AppointmentStatus::Missed)
            ->with(['service', 'practitioner'])->latest('starts_at')->get()
            ->partition(fn (Appointment $appointment) => $appointment->status === AppointmentStatus::Booked && $appointment->starts_at->isFuture());

        // Or the back button still shows them on a shared phone, after logging out.
        return response()->view('site.booking.visits', ['coming' => $coming->reverse(), 'earlier' => $earlier])
            ->header('Cache-Control', 'no-store, private');
    }

    /** Send the link. The answer is the same for an address that we don't know (docs/adr/0004). */
    public function store(VisitsLinkRequest $request): RedirectResponse
    {
        if ($request->isOverLimit()) {
            return to_route('booking.visits.index')->withInput()->with('limited', true);
        }

        Mail::queue(new VisitsLink(VisitorLogin::code($request->validated('email')))->locale(app()->getLocale()));
        $request->countForLimit();

        return to_route('booking.visits.index')->with('sent', true);
    }
}
