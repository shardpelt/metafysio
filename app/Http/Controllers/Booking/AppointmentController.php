<?php

namespace App\Http\Controllers\Booking;

use App\Actions\Scheduling\BookAppointment;
use App\Actions\Scheduling\CancelAppointment;
use App\Actions\Scheduling\ChoosePractitioner;
use App\Actions\Scheduling\FindFreeSlots;
use App\Actions\Scheduling\MoveAppointment;
use App\Enums\Scheduling\AppointmentStatus;
use App\Exceptions\TimeTaken;
use App\Http\Controllers\Controller;
use App\Http\Middleware\KeepCampaign;
use App\Http\Requests\Booking\BookingRequest;
use App\Models\Scheduling\Appointment;
use App\Models\Scheduling\Service;
use App\Models\User;
use App\Support\AppointmentLink;
use App\Support\Languages;
use App\Support\PracticeClock;
use Illuminate\Database\Eloquent\Collection;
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

        $chosen = $request->integer('practitioner') ?: null;
        $practitioners = $this->practitioners($service, $chosen);

        if (! $this->whoIsFree($practitioners, $service->minutes, $request->query('start'))) {
            $request->session()->reflash();

            return $this->taken($service, $chosen);
        }

        $start = PracticeClock::utc($request->query('start'));

        return view('site.booking.details', [
            'service' => $service,
            'practitioner' => $chosen ? $practitioners->first() : null,
            'start' => $start,
            'deadline' => (new Appointment(['starts_at' => $start]))->deadline(),
            'languages' => $this->perLanguage(fn (string $locale) => route('booking.appointments.create', [
                'locale' => $locale, 'service' => $service, 'start' => $request->query('start'), 'practitioner' => $chosen,
            ])),
        ]);
    }

    public function store(BookingRequest $request, Service $service, ChoosePractitioner $choose, BookAppointment $book): RedirectResponse
    {
        abort_unless($service->is_published, 404);

        if ($appointment = $this->sentBefore($request)) {
            return $this->toPage($appointment);
        }

        if ($request->isOverLimit()) {
            return back()->withInput()->with('limited', true);
        }

        $chosen = $request->integer('practitioner') ?: null;
        $start = PracticeClock::utc($request->validated('start'));

        try {
            $free = $this->whoIsFree($this->practitioners($service, $chosen), $service->minutes, $request->validated('start'));
            $appointment = $book->handle(
                $service,
                $choose->handle($free ?: throw new TimeTaken, $start),
                $start,
                [...$request->person(), 'answers' => $request->answers(), 'locale' => app()->getLocale(), 'campaign' => KeepCampaign::code($request)],
            );
        } catch (TimeTaken) {
            return $this->taken($service, $chosen)->withInput();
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

    /** Another time with the same practitioner: first all that are free, then the one that was chosen, to say yes to. */
    public function edit(Request $request, Appointment $appointment): View|RedirectResponse
    {
        if (! $appointment->isChangeable()) {
            return $this->toPage($appointment);
        }

        $chosen = $request->query('start');

        if ($chosen && ! $this->whoIsFree($this->sameOne($appointment), $appointment->minutes(), $chosen, $appointment)) {
            return $this->toPage($appointment, 'edit')->with('taken', true);
        }

        return view('site.booking.move', [
            'appointment' => $appointment,
            'start' => $chosen ? PracticeClock::utc($chosen) : null,
            'days' => $chosen ? [] : $this->findFreeSlots->handle($this->sameOne($appointment), $appointment->minutes(), $appointment),
            'languages' => $this->perLanguage(fn (string $locale) => AppointmentLink::to('edit', $appointment, $locale).($chosen ? "&start={$chosen}" : '')),
        ]);
    }

    public function update(Request $request, Appointment $appointment, MoveAppointment $move): RedirectResponse
    {
        if (! $appointment->isChangeable()) {
            return $this->toPage($appointment);
        }

        // Each move sends an email, so nobody can use it to fill someone's inbox. It counts as a booking with that
        // address too, or five appointments would give five times as many.
        $limits = ["move:{$appointment->id}" => 3];
        if ($appointment->email) {
            $limits[BookingRequest::senderKey($appointment->email)] = BookingRequest::MOST_PER_SENDER;
        }

        if (array_any($limits, fn (int $most, string $key) => RateLimiter::tooManyAttempts($key, $most))) {
            return $this->toPage($appointment)->with('limited', true);
        }

        try {
            $start = $request->input('start');
            throw_unless($this->whoIsFree($this->sameOne($appointment), $appointment->minutes(), $start, $appointment), TimeTaken::class);
            $move->handle($appointment, PracticeClock::utc($start));
        } catch (TimeTaken) {
            return $this->toPage($appointment, 'edit')->with('taken', true);
        }

        // A second tap moved nothing.
        if ($appointment->wasChanged()) {
            foreach (array_keys($limits) as $key) {
                RateLimiter::hit($key, decaySeconds: 3600);
            }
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

    /**
     * Who could do it: whoever does this service, or only the one that was chosen.
     *
     * @return Collection<int, User>
     */
    private function practitioners(Service $service, ?int $chosen): Collection
    {
        return $service->practitioners()->treating()->when($chosen, fn ($query, int $id) => $query->whereKey($id))->get(['users.id', 'users.name']);
    }

    /**
     * Whoever has the appointment, unless they don't work here any more.
     *
     * @return Collection<int, User>
     */
    private function sameOne(Appointment $appointment): Collection
    {
        return User::query()->treating()->whereKey($appointment->practitioner_id)->get();
    }

    /**
     * @param  Collection<int, User>  $practitioners
     * @param  mixed  $start  what an address or a form says: "2027-01-11T08:00", if it is right
     * @return list<int> the ids of who is free then
     */
    private function whoIsFree(Collection $practitioners, int $minutes, mixed $start, ?Appointment $moving = null): array
    {
        return is_string($start)
            ? array_merge(...array_values($this->findFreeSlots->handle($practitioners, $minutes, $moving)))[$start] ?? []
            : [];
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

    private function taken(Service $service, ?int $practitioner): RedirectResponse
    {
        return to_route('booking.services.show', ['service' => $service, 'practitioner' => $practitioner])->with('taken', true);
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
