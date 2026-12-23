<?php

namespace App\Http\Controllers\Booking;

use App\Actions\Scheduling\BookAppointment;
use App\Actions\Scheduling\CancelAppointment;
use App\Actions\Scheduling\FindFreeSlots;
use App\Actions\Scheduling\MoveAppointment;
use App\Enums\Scheduling\AppointmentStatus;
use App\Exceptions\TimeTaken;
use App\Http\Controllers\Controller;
use App\Http\Middleware\KeepCampaign;
use App\Http\Requests\Booking\BookingRequest;
use App\Models\Scheduling\Appointment;
use App\Models\Scheduling\Service;
use App\Support\AppointmentLink;
use App\Support\Languages;
use App\Support\PracticeClock;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\RateLimiter;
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

        $start = $this->freeStart($service->minutes, $request->query('start'));

        if (! $start) {
            $request->session()->reflash();

            return $this->taken($service);
        }

        return view('site.booking.details', [
            'service' => $service,
            'start' => $start,
            'deadline' => (new Appointment(['starts_at' => $start]))->deadline(),
            'languages' => $this->perLanguage(fn (string $locale) => route('booking.appointments.create', [
                'locale' => $locale, 'service' => $service, 'start' => $request->query('start'),
            ])),
        ]);
    }

    public function store(BookingRequest $request, Service $service, BookAppointment $book): RedirectResponse
    {
        abort_unless($service->is_published, 404);

        if ($appointment = $this->sentBefore($request)) {
            return $this->toPage($appointment);
        }

        if ($request->isOverLimit()) {
            return back()->withInput()->with('limited', true);
        }

        try {
            $appointment = $book->handle(
                $service,
                $this->freeStart($service->minutes, $request->validated('start')) ?? throw new TimeTaken,
                [...$request->person(), 'locale' => app()->getLocale(), 'campaign' => KeepCampaign::code($request)],
            );
        } catch (TimeTaken) {
            return $this->taken($service)->withInput();
        }

        $request->countForLimit();
        $request->session()->put('booked', $appointment->id);

        return $this->toPage($appointment);
    }

    public function show(Appointment $appointment): View
    {
        $view = match ($appointment->status) {
            AppointmentStatus::Booked => 'site.booking.booked',
            AppointmentStatus::Cancelled => 'site.booking.cancelled',
            default => abort(404),
        };

        return view($view, [
            'appointment' => $appointment,
            'languages' => $this->perLanguage(fn (string $locale) => AppointmentLink::to('show', $appointment, $locale)),
        ]);
    }

    /** Another time: first all that are free, then the one that was chosen, to say yes to. */
    public function edit(Request $request, Appointment $appointment): View|RedirectResponse
    {
        if (! $appointment->isChangeable()) {
            return $this->toPage($appointment);
        }

        $chosen = $request->query('start');
        $start = $chosen ? $this->freeStart($appointment->minutes(), $chosen, $appointment) : null;

        if ($chosen && ! $start) {
            return $this->toPage($appointment, 'edit')->with('taken', true);
        }

        return view('site.booking.move', [
            'appointment' => $appointment,
            'start' => $start,
            'days' => $start ? [] : $this->findFreeSlots->handle($appointment->minutes(), $appointment),
            'languages' => $this->perLanguage(fn (string $locale) => AppointmentLink::to('edit', $appointment, $locale).($start ? "&start={$chosen}" : '')),
        ]);
    }

    public function update(Request $request, Appointment $appointment, MoveAppointment $move): RedirectResponse
    {
        if (! $appointment->isChangeable()) {
            return $this->toPage($appointment);
        }

        // Each move sends an email, so nobody can use it to fill someone's inbox.
        if (RateLimiter::tooManyAttempts($limit = "move:{$appointment->id}", 3)) {
            return $this->toPage($appointment)->with('limited', true);
        }

        try {
            $move->handle(
                $appointment,
                $this->freeStart($appointment->minutes(), $request->input('start'), $appointment) ?? throw new TimeTaken,
            );
        } catch (TimeTaken) {
            return $this->toPage($appointment, 'edit')->with('taken', true);
        }

        // A second tap moved nothing.
        if ($appointment->wasChanged()) {
            RateLimiter::hit($limit, decaySeconds: 3600);
        }

        return $this->toPage($appointment)->with('moved', true);
    }

    public function destroy(Appointment $appointment, CancelAppointment $cancel): RedirectResponse
    {
        if ($appointment->isChangeable()) {
            $cancel->handle($appointment);
        }

        return $this->toPage($appointment);
    }

    /** The free start that an address or a form names, "2027-01-11T08:00", if it is one. */
    private function freeStart(int $minutes, mixed $name, ?Appointment $moving = null): ?CarbonImmutable
    {
        return Arr::first(
            Arr::flatten($this->findFreeSlots->handle($minutes, $moving)),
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

    private function toPage(Appointment $appointment, string $page = 'show'): RedirectResponse
    {
        return redirect()->to(AppointmentLink::to($page, $appointment, app()->getLocale()));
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
