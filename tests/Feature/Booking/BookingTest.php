<?php

use App\Enums\Scheduling\AppointmentStatus;
use App\Models\Content\Specialty;
use App\Models\Content\Text;
use App\Models\Scheduling\Appointment;
use App\Models\Scheduling\OpeningHour;
use App\Models\Scheduling\Service;
use App\Models\User;
use App\Support\PracticeClock;
use Illuminate\Testing\TestResponse;

// It is Monday 4 January 2027, eight in the morning on Aruba. The practice is open on Mondays.
beforeEach(function () {
    $this->travelTo(PracticeClock::utc('2027-01-04 08:00'));

    opened(1, '08:00', '17:00');

    $this->service = Service::factory()->create(['name' => ['en' => 'First visit', 'nl' => 'Eerste afspraak'], 'minutes' => 45, 'price' => '120.00']);
});

/**
 * Fills in the form for Monday 11 January at nine, and sends it.
 *
 * @param  array<string, mixed>  $changes
 */
function book(array $changes = [], string $locale = 'en'): TestResponse
{
    return test()->from(details($locale))->post("/{$locale}/book/".test()->service->id, [
        'start' => '2027-01-11T09:00',
        'name' => 'Example Person',
        'birth_day' => '14',
        'birth_month' => '5',
        'birth_year' => '1990',
        'phone' => '+297 560 1234',
        'email' => 'person@example.com',
        ...$changes,
    ]);
}

function details(string $locale = 'en'): string
{
    return "/{$locale}/book/".test()->service->id.'/details?start=2027-01-11T09%3A00';
}

test('someone books from the home page, without an account', function () {
    $this->get('/en')->assertSee(url('/en/book'));
    $this->get('/en/book')->assertSee('First visit')->assertSee(url("/en/book/{$this->service->id}"));
    $this->get("/en/book/{$this->service->id}")
        ->assertSeeInOrder(['Monday 4 January', '12:00 PM', 'Monday 11 January', '8:00 AM'])
        ->assertSee('Aruba time')
        ->assertSee(url(details()));
    $this->get(details())->assertSeeInOrder(['Monday 11 January', '9:00 AM', 'First visit', '45 min', '120.00', 'Who comes?']);

    $this->followingRedirects();
    book()->assertOk()->assertSeeInOrder(['Your appointment is booked', 'Monday 11 January', '9:00 AM', 'First visit', '45 min', '120.00']);

    expect(Appointment::sole())
        ->service_id->toBe($this->service->id)
        ->starts_at->toEqual(PracticeClock::utc('2027-01-11 09:00'))
        ->ends_at->toEqual(PracticeClock::utc('2027-01-11 09:45'))
        ->status->toBe(AppointmentStatus::Booked)
        ->price->toBe('120.00')
        ->name->toBe('Example Person')
        ->date_of_birth->toDateString()->toBe('1990-05-14')
        ->phone->toBe('+297 560 1234')
        ->email->toBe('person@example.com')
        ->guardian_name->toBeNull()
        ->locale->toBe('en');
});

test('it works the same in Dutch, and the language is kept for later emails', function () {
    $this->get("/nl/book/{$this->service->id}")->assertSeeInOrder(['Eerste afspraak', 'Maandag 11 januari', '08:00']);

    $this->followingRedirects();
    book(locale: 'nl')->assertOk()->assertSeeInOrder(['Je afspraak staat vast', 'Maandag 11 januari', '09:00']);

    expect(Appointment::sole()->locale)->toBe('nl');
});

test('Book on the page of a specialty goes straight to the times of its service', function () {
    $specialty = Specialty::factory()->for($this->service)->create();

    $this->get("/en/specialties/{$specialty->slug}")->assertSee(url("/en/book/{$this->service->id}"));
});

test('what is missing or wrong is said on the page, and nothing is booked', function (array $changes, string $message) {
    book($changes)->assertRedirect(details());

    $this->get(details())->assertSee('Not booked yet.')->assertSee($message);
    expect(Appointment::count())->toBe(0);
})->with([
    'no name' => [['name' => ''], 'Fill in the name of who comes.'],
    'a name that is too long' => [['name' => str_repeat('x', 101)], 'Fill in the name of who comes.'],
    'a day that does not exist' => [['birth_day' => '31', 'birth_month' => '2'], 'Fill in the day, the month and the whole year, like 14 5 1990.'],
    'a year of two digits' => [['birth_year' => '90'], 'Fill in the day, the month and the whole year, like 14 5 1990.'],
    'a birthday in the future' => [['birth_year' => '2028'], 'Fill in the day, the month and the whole year, like 14 5 1990.'],
    'no phone number' => [['phone' => 'none'], 'Fill in a phone number, like 560 1234 or +31 6 12345678.'],
    'an email address without its end' => [['email' => 'person@example'], 'Fill in an email address, like name@example.com.'],
]);

test('what was typed is still there after a mistake', function () {
    book(['name' => ''])->assertRedirect(details());

    $page = $this->get(details());
    foreach (['14', '5', '1990', '+297 560 1234', 'person@example.com'] as $typed) {
        $page->assertSee('value="'.$typed.'"', escape: false);
    }
});

test('someone under 18 needs a parent or guardian who agrees', function () {
    // Turns 18 the day after the visit.
    $minor = ['birth_day' => '12', 'birth_month' => '1', 'birth_year' => '2009'];
    $guardian = ['guardian_name' => 'Example Parent', 'guardian_phone' => '560 4321', 'guardian_agrees' => '1'];

    $this->get(details())->assertDontSee('<details  open', escape: false);
    book($minor)->assertRedirect(details());
    $this->get(details())->assertSee('<details  open', escape: false)
        ->assertSee('Someone under 18 needs a parent or guardian. Fill in their name.')
        ->assertSee('Fill in the phone number of the parent or guardian.')
        ->assertSee('Someone under 18 can come when a parent or guardian agrees.');

    book([...$minor, ...$guardian, 'guardian_agrees' => null])->assertRedirect(details());
    expect(Appointment::count())->toBe(0);

    book([...$minor, ...$guardian]);
    expect(Appointment::sole())->guardian_name->toBe('Example Parent')->guardian_phone->toBe('560 4321');
});

test('someone who is 18 on the day of the visit needs nobody, and then we keep nobody', function () {
    book(['birth_day' => '11', 'birth_month' => '1', 'birth_year' => '2009', 'guardian_name' => 'Example Parent', 'guardian_phone' => '560 4321'])
        ->assertSessionHasNoErrors();

    expect(Appointment::sole())->guardian_name->toBeNull()->guardian_phone->toBeNull();
});

test('when someone else was first, the other times are shown and what was typed is still there', function () {
    $this->get(details())->assertOk();
    Appointment::factory()->for($this->service)->at('2027-01-11 09:30')->create();

    book()->assertRedirect("/en/book/{$this->service->id}");
    $this->get("/en/book/{$this->service->id}")->assertSee('That time is no longer free.')->assertDontSee(url(details()));
    // The next one they tap is gone too.
    $this->get("/en/book/{$this->service->id}/details?start=2027-01-11T09:30")->assertRedirect("/en/book/{$this->service->id}");
    $this->get("/en/book/{$this->service->id}")->assertSee('That time is no longer free.');
    $this->get("/en/book/{$this->service->id}/details?start=2027-01-11T10:15")->assertOk()->assertSee('Example Person');

    expect(Appointment::count())->toBe(1);
});

test('only a free time has a form', function (string $start) {
    $this->get("/en/book/{$this->service->id}/details?start={$start}")->assertRedirect("/en/book/{$this->service->id}");
    book(['start' => $start]);

    expect(Appointment::count())->toBe(0);
})->with(['2027-01-11T07:45', '2027-01-11T09:05', '2027-01-04T09:00', '2027-01-12T09:00', 'nonsense', '']);

test('tapping the button twice makes one appointment and shows it twice', function () {
    $first = book()->headers->get('Location');

    expect(book()->headers->get('Location'))->toBe($first)
        ->and(Appointment::count())->toBe(1);
});

test('after cancelling, the same time can be booked again', function () {
    book();
    Appointment::sole()->update(['status' => AppointmentStatus::Cancelled]);
    book();

    expect(Appointment::query()->standing()->count())->toBe(1);
});

test('for a second person at the same time it is another appointment', function () {
    opened(1, '08:00', '17:00', User::factory()->create());
    $this->service->practitioners()->sync(User::query()->treating()->pluck('id'));

    book();
    book(['name' => 'Second Person']);

    expect(Appointment::query()->pluck('name')->all())->toEqualCanonicalizing(['Example Person', 'Second Person']);
});

test('someone who types the details of another person learns nothing about them', function () {
    book();
    $this->flushSession();

    // The same answer as for any time that is taken, and no sign that this address was used before.
    $answer = book()->assertRedirect("/en/book/{$this->service->id}");

    expect(implode(' ', array_keys($answer->headers->all())))->not->toContain('ratelimit');
});

test('five appointments an hour is the most for one email address', function () {
    foreach (['08:00', '08:45', '09:30', '10:15', '11:00'] as $time) {
        book(['start' => "2027-01-11T{$time}"])->assertSessionMissing('limited');
        // A mistake in the form costs nothing.
        book(['start' => "2027-01-11T{$time}", 'name' => '']);
    }

    book(['start' => '2027-01-11T13:00', 'email' => 'PERSON@example.com'])->assertRedirect(details())->assertSessionHas('limited');
    $this->get(details())->assertRedirect();
    expect(Appointment::count())->toBe(5);

    book(['start' => '2027-01-11T13:00', 'email' => 'someone@example.com'])->assertSessionMissing('limited');
    $this->travel(61)->minutes();
    book(['start' => '2027-01-11T14:00'])->assertSessionMissing('limited');
    expect(Appointment::count())->toBe(7);
});

test('the hidden field for robots is in every form that anyone can send', function () {
    foreach ([details(), '/en/contact', '/en/visits'] as $page) {
        $this->get($page)->assertSee('name="website"', escape: false);
    }
});

test('a robot that fills in the hidden field books nothing, and a person whose browser did can read it', function () {
    book(['website' => 'https://example.com'])->assertRedirect(details());
    $this->get(details())->assertSee('This did not work. Please try again, or call us.');

    expect(Appointment::count())->toBe(0);
});

test('a form that was tampered with is refused, not an error', function () {
    book(['name' => ['x'], 'email' => ['x'], 'phone' => ['x'], 'guardian_name' => ['x'], 'birth_day' => ['x']])->assertRedirect(details());
    $this->get(details())->assertOk();
    book(['birth_year' => str_repeat('9', 20)])->assertRedirect(details());
    book(['start' => ['x']])->assertRedirect(details());
    $this->get("/en/book/{$this->service->id}/details?start[]=x")->assertRedirect("/en/book/{$this->service->id}");

    expect(Appointment::count())->toBe(0);
});

test('a service that is not on the site can not be booked', function () {
    $this->service->update(['is_published' => false]);

    $this->get('/en/book')->assertOk()->assertDontSee('First visit')->assertSee('You can’t book here right now.');
    $this->get("/en/book/{$this->service->id}")->assertNotFound();
    $this->get(details())->assertNotFound();
    book()->assertNotFound();
});

test('a week without room says so', function () {
    OpeningHour::query()->delete();

    $this->get("/en/book/{$this->service->id}")->assertOk()->assertSee('There is no free time in the coming weeks.');
});

test('the confirmation opens only with its own link, until the visit starts, and says nothing about who comes', function () {
    $link = book()->headers->get('Location');
    $appointment = Appointment::sole();
    $this->flushSession();

    $page = $this->get($link)->assertOk();
    // Without the ids and signatures in its links: those are random, and one in a hundred pages has "1990" in one.
    expect(preg_replace('/[0-9a-f-]{32,}/', '', $page->getContent()))
        ->not->toContain('Example Person')->not->toContain('1990')->not->toContain('560 1234')->not->toContain('person@example.com');
    preg_match('/hreflang="nl" href="([^"]+)"/', $page->getContent(), $dutch);
    $this->get(html_entity_decode($dutch[1]))->assertOk()->assertSee('Maandag 11 januari');

    $this->get("/en/appointments/{$appointment->id}")->assertForbidden();
    $this->get(str_replace('/en/', '/nl/', $link))->assertForbidden();

    $appointment->update(['status' => AppointmentStatus::Attended]);
    $this->get($link)->assertNotFound();

    $appointment->update(['status' => AppointmentStatus::Booked]);
    $this->travelTo(PracticeClock::utc('2027-01-11 09:01'));
    $this->get($link)->assertForbidden();
});

test('while booking is closed it has no pages, and Book opens WhatsApp or calls', function () {
    $confirmation = book()->headers->get('Location');
    config(['practice.booking.open' => false]);
    Text::create(['key' => 'contact.whatsapp', 'value' => ['en' => '+297 730 0000']]);

    $this->get('/en')->assertSee('wa.me/2977300000')->assertDontSee(url('/en/book'));
    $this->get('/en/book')->assertNotFound();
    $this->get("/en/book/{$this->service->id}")->assertNotFound();
    book(['start' => '2027-01-11T10:00'])->assertNotFound();

    // Someone who has an appointment keeps its page.
    $this->get($confirmation)->assertOk();
});

test('search engines find the first page, not the ones that change by the hour', function () {
    app()->detectEnvironment(fn () => 'production');

    $this->get('/en/book')->assertDontSee('noindex');
    $this->get("/en/book/{$this->service->id}")->assertSee('noindex');
});
