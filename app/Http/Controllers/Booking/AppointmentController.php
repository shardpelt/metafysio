<?php

namespace App\Http\Controllers\Booking;

use App\Actions\Scheduling\BookAppointment;
use App\Actions\Scheduling\FindFreeSlots;
use App\Enums\Scheduling\AppointmentStatus;
use App\Exceptions\TimeTaken;
use App\Http\Controllers\Controller;
use App\Http\Requests\Booking\BookingRequest;
use App\Models\Scheduling\Appointment;
use App\Models\Scheduling\Service;
use App\Support\Languages;
use App\Support\PracticeClock;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\URL;
use Illuminate\View\View;

/**
 * From a free time to an appointment, without an account. No answer here tells anything about someone else, not
 * even that they are a patient (docs/adr/0004).
 */
class AppointmentController extends Controller
{
    public function __construct(private readonly FindFreeSlots $findFreeSlots) {}

    public function create(Request $request, Service $service): View|RedirectResponse
    {
        abort_unless($service->is_published, 404);

        $start = $this->freeStart($service, $request->query('start'));

        if (! $start) {
            $request->session()->reflash();

            return $this->taken($service);
        }

        return view('site.booking.details', [
            'service' => $service,
            'start' => $start,
            'languages' => $this->perLanguage(fn (string $locale) => route('booking.appointments.create', [
                'locale' => $locale, 'service' => $service, 'start' => $request->query('start'),
            ])),
        ]);
    }

    public function store(BookingRequest $request, Service $service, BookAppointment $book): RedirectResponse
    {
        abort_unless($service->is_published, 404);

        if ($appointment = $this->sentBefore($request)) {
            return redirect()->to($this->link($appointment, $appointment->locale));
        }

        if ($request->isOverLimit()) {
            return back()->withInput()->with('limited', true);
        }

        try {
            $appointment = $book->handle(
                $service,
                $this->freeStart($service, $request->validated('start')) ?? throw new TimeTaken,
                [...$request->person(), 'locale' => app()->getLocale()],
            );
        } catch (TimeTaken) {
            return $this->taken($service)->withInput();
        }

        $request->countForLimit();
        $request->session()->put('booked', $appointment->id);

        return redirect()->to($this->link($appointment, $appointment->locale));
    }

    public function show(Appointment $appointment): View
    {
        abort_unless($appointment->status === AppointmentStatus::Booked, 404);

        return view('site.booking.booked', [
            'appointment' => $appointment->load('service'),
            'languages' => $this->perLanguage(fn (string $locale) => $this->link($appointment, $locale)),
        ]);
    }

    /** The free start that an address or a form names, "2027-01-11T08:00", if it is one. */
    private function freeStart(Service $service, mixed $name): ?CarbonImmutable
    {
        return Arr::first(
            Arr::flatten($this->findFreeSlots->handle($service)),
            fn (CarbonImmutable $start) => PracticeClock::local($start)->format('Y-m-d\TH:i') === $name,
        );
    }

    /** The button was tapped twice: the second time shows the appointment that the first one made. */
    private function sentBefore(BookingRequest $request): ?Appointment
    {
        return Appointment::query()
            ->standing()
            ->whereKey($request->session()->get('booked'))
            ->where('starts_at', PracticeClock::utc($request->validated('start')))
            ->where('name', $request->validated('name'))
            ->where('email', $request->validated('email'))
            ->first();
    }

    private function taken(Service $service): RedirectResponse
    {
        return to_route('booking.services.show', $service)->with('taken', true);
    }

    /** Signed, so nobody can make one up, and it stops when the visit starts. */
    private function link(Appointment $appointment, string $locale): string
    {
        return URL::temporarySignedRoute('booking.appointments.show', $appointment->starts_at, [
            'locale' => $locale, 'appointment' => $appointment,
        ]);
    }

    /**
     * @param  callable(string): string  $address
     * @return array<string, string> by language, for the language menu
     */
    private function perLanguage(callable $address): array
    {
        return Arr::mapWithKeys(Languages::codes(), fn (string $locale) => [$locale => $address($locale)]);
    }
}
