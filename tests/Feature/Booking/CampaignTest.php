<?php

use App\Enums\Scheduling\AppointmentStatus;
use App\Models\Content\Specialty;
use App\Models\Content\Text;
use App\Models\Scheduling\Appointment;
use App\Models\Scheduling\OpeningHour;
use App\Models\Scheduling\Service;
use App\Support\PracticeClock;
use Inertia\Testing\AssertableInertia as Assert;

// It is Monday 4 January 2027, eight in the morning on Aruba.
beforeEach(function () {
    $this->travelTo(PracticeClock::utc('2027-01-04 08:00'));
    OpeningHour::create(['weekday' => 1, 'opens_at' => '08:00', 'closes_at' => '17:00']);
    $this->service = Service::factory()->create(['minutes' => 45]);
});

/** Opens a page and gives back the first link or form that goes on to this address, as a browser reads it. */
function follow(string $page, string $to): string
{
    $html = test()->get($page)->assertOk()->getContent();
    preg_match('~<(?:a|form)\b[^>]*?(?:href|action)="([^"]*'.preg_quote($to, '~').'[^"]*)"~', $html, $found);

    return html_entity_decode($found[1] ?? "no link to {$to} on {$page}");
}

/** @return array<string, string> */
function booker(array $changes = []): array
{
    return ['start' => '2027-01-11T09:00', 'name' => 'Example Person', 'birth_day' => '14', 'birth_month' => '5', 'birth_year' => '1990', 'phone' => '560 1234', 'email' => 'person@example.com', ...$changes];
}

test('an appointment knows the ad, from the first page through every link to the form', function () {
    Specialty::factory()->for($this->service)->create(['name' => ['en' => 'Back & neck']]);

    $times = follow('/en/specialties/back-and-neck?c=Spring-Back', "/en/book/{$this->service->id}");
    $details = follow($times, 'start=2027-01-11T09%3A00');
    $form = follow($details, "/en/book/{$this->service->id}?c=");

    expect($times)->toEndWith('?c=spring-back')->and($details)->toEndWith('&c=spring-back');

    // The page of the appointment has a signed address, which can't take anything more.
    $this->followingRedirects()->from($details)->post($form, booker())->assertOk()->assertSee('Your appointment is booked');
    expect(Appointment::sole()->campaign)->toBe('spring-back');
});

test('it goes along through home, the list of services, another language and a time that was taken', function () {
    expect(follow('/en?c=spring', '/en/book'))->toEndWith('/en/book?c=spring')
        ->and(follow('/en/book?c=spring', $this->service->id))->toEndWith('?c=spring')
        ->and(follow('/en?c=spring', '/nl'))->toEndWith('/nl?c=spring');

    $this->get('/?c=spring')->assertRedirectContains('?c=spring');
    $this->post("/en/book/{$this->service->id}?c=spring", booker(['start' => '2027-01-11T03:00']))
        ->assertRedirect("/en/book/{$this->service->id}?c=spring");
});

test('a link to someone else gets no code', function () {
    Text::create(['key' => 'contact.whatsapp', 'value' => ['en' => '+297 730 0000']]);

    expect(follow('/en?c=spring', 'https://wa.me/2977300000'))->not->toContain('spring');
});

test('only a code goes along', function (string $query) {
    $this->get("/en?{$query}")->assertOk()->assertDontSee('?c=', escape: false)->assertDontSee('&c=', escape: false);

    $this->post("/en/book/{$this->service->id}?{$query}", booker());
    expect(Appointment::sole()->campaign)->toBeNull();
})->with([
    'nothing' => [''],
    'what Facebook adds, which points to one person' => ['fbclid=IwAR0abc'],
    'something with a quote' => ['c='.rawurlencode('"><b>x')],
    'something long' => ['c='.str_repeat('a', 41)],
    'a list' => ['c[]=a'],
]);

test('staff see how many appointments each ad brought, and not whose', function () {
    $appointments = Appointment::factory()->for($this->service);
    $appointments->at('2027-01-11 09:00')->create(['campaign' => 'spring-back', 'status' => AppointmentStatus::Attended]);
    $appointments->at('2027-01-11 10:00')->create(['campaign' => 'spring-back', 'status' => AppointmentStatus::Cancelled]);
    $appointments->at('2027-01-11 11:00')->create();
    $this->travel(1)->day();
    $appointments->at('2027-01-11 12:00')->create(['campaign' => 'divers']);

    $this->actingAsStaff()->get(route('practice.campaigns.index'))->assertInertia(fn (Assert $page) => $page
        ->component('practice/campaigns/Index')
        ->where('campaigns', [
            ['code' => 'divers', 'appointments' => 1, 'attended' => 0, 'cancelled' => 0],
            ['code' => 'spring-back', 'appointments' => 2, 'attended' => 1, 'cancelled' => 1],
        ]));
});
