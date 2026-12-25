<?php

use App\Actions\Scheduling\BookAppointment;
use App\Actions\Scheduling\CancelAppointment;
use App\Actions\Scheduling\MoveAppointment;
use App\Enums\Scheduling\AppointmentChange;
use App\Enums\Scheduling\AppointmentStatus;
use App\Mail\AppointmentMail;
use App\Mail\AppointmentReminder;
use App\Mail\PracticeNotice;
use App\Models\Content\Text;
use App\Models\Scheduling\Appointment;
use App\Models\Scheduling\Service;
use App\Models\User;
use App\Support\AppointmentLink;
use App\Support\PracticeClock;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia as Assert;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mime\Email;

// It is Monday 4 January 2027, eight in the morning on Aruba.
beforeEach(function () {
    $this->travelTo(PracticeClock::utc('2027-01-04 08:00'));

    Text::create(['key' => 'contact.email', 'value' => ['en' => 'practice@example.com']]);
    Text::create(['key' => 'contact.address', 'value' => ['en' => "Example Street 1, upstairs\nOranjestad"]]);
    $this->practitioner = User::factory()->create(['email' => 'practitioner@example.com']);
    $this->service = Service::factory()->create(['name' => ['en' => 'Shockwave therapy'], 'minutes' => 45, 'price' => '120.00']);
});

function bookByMail(string $locale = 'en', ?string $email = 'booker@example.com'): Appointment
{
    return app(BookAppointment::class)->handle(test()->service, practitioner(), PracticeClock::utc('2027-01-11 09:00'), [
        'name' => 'Example Person', 'phone' => '+297 560 1234', 'email' => $email, 'locale' => $locale,
    ]);
}

/** @return Collection<int, Email> what was sent to this address, oldest first */
function sentTo(string $address): Collection
{
    return Mail::mailer()->getSymfonyTransport()->messages()
        ->map(fn (SentMessage $sent) => $sent->getOriginalMessage())
        ->filter(fn (Email $email) => $email->getTo()[0]->getAddress() === $address)->values();
}

/** A mail server that answers every email with this error. */
function mailServerSays(string $error): void
{
    Mail::extend('broken', fn () => new class($error) extends AbstractTransport
    {
        public function __construct(private readonly string $error)
        {
            parent::__construct();
        }

        protected function doSend(SentMessage $message): void
        {
            throw new TransportException($this->error, 550);
        }

        public function __toString(): string
        {
            return 'broken://';
        }
    });
    config(['mail.mailers.broken' => ['transport' => 'broken'], 'mail.default' => 'broken']);
}

test('the booker gets an email about a booking, a move and a cancellation', function () {
    $appointment = bookByMail();
    app(MoveAppointment::class)->handle($appointment, PracticeClock::utc('2027-01-12 14:00'));
    app(CancelAppointment::class)->handle($appointment);

    [$booked, $moved, $cancelled] = sentTo('booker@example.com')->all();

    expect($booked->getSubject())->toBe('Your appointment is booked')
        ->and($booked->getReplyTo()[0]->getAddress())->toBe('practice@example.com')
        ->and($booked->getTextBody())->toContain('Monday 11 January, 9:00 AM', '45 min', 'about AWG', 'Example Street 1, upstairs', 'until Sunday 10 January, 9:00 AM')
        ->and($booked->getAttachments()[0]->getFilename())->toBe('appointment.ics')
        ->and($moved->getSubject())->toBe('Your appointment has moved')
        ->and($moved->getTextBody())->toContain('Tuesday 12 January, 2:00 PM')
        ->and($cancelled->getSubject())->toBe('Your appointment is cancelled')
        ->and($cancelled->getTextBody())->toContain('It was on Tuesday 12 January, 2:00 PM', '/en/book')
        ->and($cancelled->getAttachments())->toBe([]);
});

test('the practice gets them too, and learns when but not who', function () {
    $appointment = bookByMail('nl');
    app(MoveAppointment::class)->handle($appointment, PracticeClock::utc('2027-01-12 14:00'));
    app(CancelAppointment::class)->handle($appointment);

    $notices = sentTo('practice@example.com');

    expect($notices->map->getSubject()->all())->toBe(['New appointment', 'Appointment moved', 'Appointment cancelled'])
        ->and($notices[0]->getTextBody())->toContain('Monday 11 January, 9:00 AM', "with {$this->practitioner->name}", route('practice.today'))
        ->and(array_map(fn ($address) => $address->getAddress(), $notices[0]->getTo()))->toBe(['practice@example.com', 'practitioner@example.com']);
});

test('no email names the person, the service or how to reach them', function () {
    $appointment = bookByMail();
    app(MoveAppointment::class)->handle($appointment, PracticeClock::utc('2027-01-12 14:00'));
    app(CancelAppointment::class)->handle($appointment);

    $emails = [...sentTo('booker@example.com'), ...sentTo('practice@example.com')];
    expect($emails)->toHaveCount(6);

    foreach ($emails as $email) {
        $attached = implode('', array_map(fn ($file) => $file->getBody(), $email->getAttachments()));
        expect($email->getSubject().$email->getHtmlBody().$email->getTextBody().$attached)
            ->not->toContain('Example Person')->not->toContain('Shockwave')->not->toContain('560 1234')->not->toContain('src=');
    }
});

test('the email is in the language of the booking, and its button opens the page', function (string $locale, string $title, string $day, string $price) {
    $appointment = bookByMail($locale);
    $email = sentTo('booker@example.com')->sole();

    expect($email->getSubject())->toBe($title)
        ->and(str_replace("\u{A0}", ' ', $email->getTextBody()))->toContain($day, $price)
        ->and($email->getHtmlBody())->toContain('lang="'.$locale.'"')
        ->and(app()->getLocale())->toBe('en');

    preg_match('#href="([^"]+/appointments/[^"]+)"#', $email->getHtmlBody(), $link);
    $this->get(html_entity_decode($link[1]))->assertOk()->assertSee($title);
    expect(html_entity_decode($link[1]))->toBe(AppointmentLink::to('show', $appointment, $locale));
})->with([
    'Dutch' => ['nl', 'Je afspraak staat vast', 'Maandag 11 januari, 09:00', 'AWG 120,00'],
    'Papiamento' => ['pap', 'Bo cita ta confirma', 'Dialuna 11 januari, 09:00', 'AWG 120.00'],
]);

test('without an email address nobody gets one but the practice, and without its address only the practitioner, unless they left', function () {
    $appointment = bookByMail(email: null);
    expect(sentTo('practice@example.com'))->toHaveCount(1);

    Text::query()->where('key', 'contact.email')->delete();
    app(CancelAppointment::class)->handle($appointment);

    expect(sentTo('practitioner@example.com'))->toHaveCount(1)
        ->and(Mail::mailer()->getSymfonyTransport()->messages())->toHaveCount(2);

    $this->practitioner->update(['is_active' => false]);
    app(CancelAppointment::class)->handle(Appointment::factory()->for($this->practitioner, 'practitioner')->at('2027-01-11 14:00')->create(['email' => null]));
    expect(Mail::mailer()->getSymfonyTransport()->messages())->toHaveCount(2);
});

test('nothing is sent when nothing changed', function () {
    $appointment = bookByMail();
    app(MoveAppointment::class)->handle($appointment->fresh(), PracticeClock::utc('2027-01-11 09:00'));

    expect(sentTo('booker@example.com'))->toHaveCount(1);
});

test('what still waits when the appointment is cancelled is not sent', function () {
    $appointment = Appointment::factory()->for($this->service)->create(['email' => 'booker@example.com', 'status' => AppointmentStatus::Cancelled]);

    Mail::send(new AppointmentMail($appointment, AppointmentChange::Booked));
    Mail::send(new PracticeNotice($appointment, AppointmentChange::Moved));

    expect(Mail::mailer()->getSymfonyTransport()->messages())->toBeEmpty();
});

test('what still waits when the visit has started is not sent', function () {
    $appointment = Appointment::factory()->for($this->service)->at('2027-01-04 08:30')->create(['email' => 'booker@example.com']);
    $this->travelTo(PracticeClock::utc('2027-01-04 08:31'));

    Mail::send(new AppointmentReminder($appointment));
    Mail::send(new AppointmentMail($appointment, AppointmentChange::Moved));
    Mail::send(new PracticeNotice($appointment, AppointmentChange::Booked));

    expect(Mail::mailer()->getSymfonyTransport()->messages())->toBeEmpty();
});

test('whoever loses an appointment to a colleague hears it too, unless they left', function () {
    $colleague = User::factory()->create(['email' => 'colleague@example.com']);
    $appointment = bookByMail();
    $to = fn (Email $email) => array_map(fn ($address) => $address->getAddress(), $email->getTo());

    app(MoveAppointment::class)->handle($appointment, $appointment->starts_at, $colleague);
    // Moved again, it is no news for the first one.
    app(MoveAppointment::class)->handle($appointment, PracticeClock::utc('2027-01-12 14:00'));
    $colleague->update(['is_active' => false]);
    app(MoveAppointment::class)->handle($appointment->fresh(), PracticeClock::utc('2027-01-12 14:00'), $this->practitioner);

    [, $taken, $moved, $back] = sentTo('practice@example.com')->all();
    expect($to($taken))->toBe(['practice@example.com', 'colleague@example.com', 'practitioner@example.com'])
        ->and($taken->getTextBody())->toContain("with {$colleague->name}", "It was with {$this->practitioner->name}")
        ->and($to($moved))->toBe(['practice@example.com', 'colleague@example.com'])
        ->and($moved->getTextBody())->not->toContain('It was with')
        ->and($to($back))->toBe(['practice@example.com', 'practitioner@example.com']);
});

test('the queue tries for an hour and a half, and holds nothing about a person', function () {
    config(['queue.default' => 'database', 'queue.connections.database.table' => 'waiting']);
    DB::statement('create table waiting (id bigserial, queue text, payload text, attempts int, reserved_at int, available_at int, created_at int)');

    $appointment = bookByMail();
    $waiting = DB::table('waiting')->pluck('payload');

    expect($waiting)->toHaveCount(2)
        ->and($waiting->join(''))->toContain($appointment->id, '"maxTries":5', '"backoff":"60,300,900,3600"')
        ->not->toContain('booker@example.com')->not->toContain('Example Person')->not->toContain('practice@example.com');
});

test('the answer of a mail server, which quotes the address, stays out of the error', function (string $address) {
    mailServerSays('550 No such user: booker@example.com');
    $appointment = Appointment::factory()->for($this->service)->create(['email' => $address]);

    expect(fn () => Mail::send(new AppointmentMail($appointment, AppointmentChange::Booked)))
        ->toThrow(fn (RuntimeException $e) => expect((string) $e)->toContain('The email was not sent')->not->toContain('booker'));
})->with(['refused' => 'booker@example.com', 'impossible' => 'booker@@example']);

test('when the last try fails, today says whom to call, until a later email arrives', function () {
    $appointment = Appointment::factory()->for($this->service)->at('2027-01-11 09:00')
        ->create(['name' => 'Example Person', 'phone' => '+297 560 1234', 'email' => 'booker@example.com', 'locale' => 'en']);
    $changed = $appointment->refresh()->updated_at;

    new AppointmentMail($appointment, AppointmentChange::Booked)->failed();

    $this->actingAsStaff()->get(route('practice.today'))->assertInertia(fn (Assert $page) => $page
        ->has('toCall', 1, fn (Assert $call) => $call
            ->where('moment', 'Monday 11 January, 9:00 AM')->where('name', 'Example Person')->where('phone', '+297 560 1234')
            ->where('cancelled', false)->where('id', $appointment->id)));
    expect($appointment->refresh()->updated_at)->toEqual($changed);

    app(MoveAppointment::class)->handle($appointment, PracticeClock::utc('2027-01-12 14:00'));

    $this->get(route('practice.today'))->assertInertia(fn (Assert $page) => $page->has('toCall', 0));
});

test('whoever had to be called is off the list once the visit starts', function () {
    $appointment = Appointment::factory()->for($this->service)->at('2027-01-11 09:00')->create();
    $appointment->markMailFailed(now(), AppointmentChange::Booked);

    $this->travelTo(PracticeClock::utc('2027-01-11 09:00'));

    $this->actingAsStaff()->get(route('practice.today'))->assertInertia(fn (Assert $page) => $page->has('toCall', 0));
});
