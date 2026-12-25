<?php

use App\Enums\Scheduling\AppointmentStatus;
use App\Mail\VisitsLink;
use App\Models\Scheduling\Appointment;
use App\Models\Scheduling\Service;
use App\Models\User;
use App\Support\VisitorLogin;
use Illuminate\Support\Facades\Mail;

beforeEach(function () {
    $this->travelTo('2027-01-04 12:00');
    $this->service = Service::factory()->create(['name' => ['en' => 'Follow-up treatment']]);
    $this->book = fn (string $at, array $values = []) => Appointment::factory()->for($this->service)->at($at)->create(['email' => 'ana@example.com', 'name' => 'Ana Example', ...$values]);
    $this->login = fn (string $email = 'ana@example.com') => $this->post(route('booking.visits.login.store', ['locale' => 'en', 'code' => VisitorLogin::code($email)]));
});

test('whoever has the inbox sees all that was booked with that address, and nothing else', function () {
    // A made-up name can hold a word that must not be on the page.
    User::factory()->create(['name' => 'Kim Janssen']);
    $coming = ($this->book)('2027-01-11 09:00');
    ($this->book)('2026-12-07 09:00', ['status' => AppointmentStatus::Attended, 'email' => 'ANA@example.com', 'name' => 'Ben Example']);
    ($this->book)('2026-12-08 09:00', ['status' => AppointmentStatus::Cancelled, 'name' => 'Cancelled Example']);
    ($this->book)('2026-12-09 09:00', ['email' => 'someone@example.com', 'name' => 'Dan Example']);
    ($this->book)('2026-12-10 09:00', ['status' => AppointmentStatus::Missed, 'name' => 'Missed Example']);
    // Staff didn't write down yet what became of it.
    ($this->book)('2026-12-11 09:00', ['name' => 'Eva Example']);

    ($this->login)()->assertRedirect('/en/visits');

    $this->get('/en/visits')->assertSeeInOrder(['Coming', 'Monday 11 January', 'Ana', 'Earlier', 'Friday 11 December', 'Eva', 'Monday 7 December', 'Ben', 'Book this again'])
        ->assertSee("/en/appointments/{$coming->id}", false)
        ->assertDontSee('Example')->assertDontSee('Cancelled')->assertDontSee('Dan')->assertDontSee('Missed');
});

test('what is not on the site any more can’t be booked again', function () {
    ($this->book)('2026-12-07 09:00', ['status' => AppointmentStatus::Attended]);
    ($this->login)();
    $this->get('/en/visits')->assertSee('Book this again');

    $this->service->update(['is_published' => false]);

    $this->get('/en/visits')->assertSee('Monday 7 December')->assertDontSee('Book this again');
});

test('logging in begins a new session, so one that someone else put in the browser is worth nothing', function () {
    $this->withCookie(config('session.cookie'), $planted = str_repeat('a', 40));

    ($this->login)();

    expect(session()->getId())->not->toBe($planted);
});

test('someone who is already inside before their time gets no link that leads nowhere', function () {
    $visit = ($this->book)('2027-01-04 09:00', ['status' => AppointmentStatus::Attended]);
    expect($visit->starts_at->isFuture())->toBeTrue();

    ($this->login)();

    $this->get('/en/visits')->assertSee('Earlier')->assertDontSee("/en/appointments/{$visit->id}", false);
});

test('the page gives the same answer for an address without visits, and only the one with visits gets an email', function (string $email, bool $sent) {
    ($this->book)('2027-01-11 09:00');
    $mails = Mail::getSymfonyTransport();

    $this->followingRedirects()->post('/nl/visits', ['email' => $email])->assertOk()->assertSee('Als je eerder met dit adres hebt geboekt');

    expect($mails->messages())->toHaveCount($sent ? 1 : 0);

    if ($sent) {
        $mail = $mails->messages()[0]->getOriginalMessage();
        expect($mail->getTo()[0]->getAddress())->toBe($email)
            ->and($mail->getSubject())->toBe('De link naar je bezoeken')
            ->and($mail->getHtmlBody())->toContain('/nl/visits/')->not->toContain('Ana');
    }
})->with([['Ana@example.com', true], ['nobody@example.com', false]]);

test('the queue does not hold the address', function () {
    expect(serialize(new VisitsLink(VisitorLogin::code('ana@example.com'))))->not->toContain('ana@example.com');
});

test('opening the link does not log in yet, because programs that check emails open it too', function () {
    ($this->book)('2027-01-11 09:00');
    $address = route('booking.visits.login', ['locale' => 'en', 'code' => VisitorLogin::code('ana@example.com')]);

    $this->get($address)->assertOk()->assertSee('See your visits')->assertDontSee('11 January');
    $this->get('/en/visits')->assertSee('Send me the link');
});

test('an old link or a made-up one asks for a new one', function () {
    $code = VisitorLogin::code('ana@example.com');
    $this->travel(VisitorLogin::MINUTES + 1)->minutes();

    foreach ([$code, 'made-up'] as $one) {
        $this->followingRedirects()->get("/en/visits/{$one}")->assertSee('That link no longer works.');
        $this->post("/en/visits/{$one}")->assertRedirect('/en/visits');
        $this->get('/en/visits')->assertSee('Send me the link');
    }
});

test('logging out hides the visits again', function () {
    ($this->book)('2027-01-11 09:00');
    ($this->login)();
    // The back button must not show them either.
    expect($this->get('/en/visits')->assertSee('11 January')->headers->get('Cache-Control'))->toContain('no-store');

    $this->delete('/en/visits')->assertRedirect('/en/visits');
    $this->get('/en/visits')->assertDontSee('11 January');
});

test('nobody can fill an inbox with links', function () {
    foreach (range(1, 5) as $ignored) {
        $this->post('/en/visits', ['email' => 'ana@example.com'])->assertSessionHas('sent');
    }

    $this->post('/en/visits', ['email' => 'Ana@example.com'])->assertSessionHas('limited');
    $this->get('/en/visits')->assertSee('Several links were asked for just now.');
});

test('a visitor who is logged in is still nobody to the practice side', function () {
    ($this->login)();

    $this->get('/practice')->assertRedirect(route('login'));
});
