<?php

use App\Actions\Scheduling\FindFreeSlots;
use App\Enums\Scheduling\AppointmentStatus;
use App\Models\Scheduling\Appointment;
use App\Models\Scheduling\Service;
use App\Models\User;
use App\Support\AppointmentLink;
use App\Support\PracticeClock;

// It is Monday 4 January 2027, eight in the morning on Aruba. The practice is open on Mondays, and there is an
// appointment next week: Monday 11 January at nine.
beforeEach(function () {
    $this->travelTo(PracticeClock::utc('2027-01-04 08:00'));

    opened(1, '08:00', '17:00');

    $this->service = Service::factory()->create(['name' => ['en' => 'First visit', 'nl' => 'Eerste afspraak'], 'minutes' => 45, 'price' => '120.00']);
    $this->appointment = Appointment::factory()->for($this->service)->at('2027-01-11 09:00')->create(['name' => 'Example Person']);
});

/** The link of the appointment, as the booker has it. */
function changeLink(string $page = 'show', string $locale = 'en', string $start = ''): string
{
    return AppointmentLink::to($page, test()->appointment, $locale).($start ? "&start={$start}" : '');
}

/** @return list<string> the free starts of next Monday, "2027-01-11T08:00" */
function freeNextMonday(): array
{
    return array_keys(app(FindFreeSlots::class)->handle(User::query()->treating()->get(), 45)['2027-01-11']);
}

test('the booker cancels through the link, and the time is free again', function () {
    $this->get(changeLink())->assertOk()
        ->assertSeeInOrder(['Your appointment is booked', 'Can’t make it after all?', 'until Sunday 10 January, 9:00 AM', 'Cancel the appointment'])
        ->assertSee(changeLink('edit'));
    expect(freeNextMonday())->not->toContain('2027-01-11T09:00');

    $this->delete(changeLink())->assertRedirect(changeLink());

    $this->get(changeLink())->assertOk()->assertSee('Your appointment is cancelled')->assertSee(url('/en/book'))->assertDontSee('Cancel the appointment');
    expect($this->appointment->refresh()->status)->toBe(AppointmentStatus::Cancelled)
        ->and(freeNextMonday())->toContain('2027-01-11T09:00');
});

test('the booker moves it, and sees the old and the new time before saying yes', function () {
    $this->get(changeLink('edit'))->assertOk()
        ->assertSeeInOrder(['Choose another time', 'Monday 11 January, 9:00 AM', 'Monday 4 January', 'Monday 11 January'])
        ->assertSee(changeLink('edit', start: '2027-01-11T14:00'));

    $this->get(changeLink('edit', start: '2027-01-11T14:00'))->assertOk()
        ->assertSeeInOrder(['Move to this time?', 'Monday 11 January', '2:00 PM', 'Now it is on Monday 11 January, 9:00 AM', 'Yes, move it']);
    expect($this->appointment->refresh()->starts_at)->toEqual(PracticeClock::utc('2027-01-11 09:00'));

    $page = $this->followingRedirects()->put(changeLink(), ['start' => '2027-01-11T14:00'])->assertOk();

    $page->assertSeeInOrder(['Your appointment has moved', 'Monday 11 January', '2:00 PM', 'First visit']);
    expect($this->appointment->refresh())
        ->starts_at->toEqual(PracticeClock::utc('2027-01-11 14:00'))
        ->ends_at->toEqual(PracticeClock::utc('2027-01-11 14:45'))
        ->status->toBe(AppointmentStatus::Booked);
});

test('it can move a quarter of an hour, because it is not in its own way', function () {
    $this->put(changeLink(), ['start' => '2027-01-11T09:15']);

    expect($this->appointment->refresh()->starts_at)->toEqual(PracticeClock::utc('2027-01-11 09:15'));
});

test('it keeps its length and price when the service changed in the meantime', function () {
    $this->service->update(['minutes' => 90, 'price' => '150.00', 'is_published' => false]);

    $this->get(changeLink('edit', start: '2027-01-11T16:15'))->assertOk()->assertSee('45 min')->assertSee('120.00');
    $this->put(changeLink(), ['start' => '2027-01-11T16:15']);

    expect($this->appointment->refresh())->ends_at->toEqual(PracticeClock::utc('2027-01-11 17:00'))->price->toBe('120.00');
});

test('a second tap changes nothing', function () {
    $this->put(changeLink(), ['start' => '2027-01-11T14:00']);
    $moved = $this->appointment->refresh()->updated_at;
    $this->travel(5)->seconds();
    $this->put(changeLink(), ['start' => '2027-01-11T14:00'])->assertRedirect(changeLink());
    expect($this->appointment->refresh()->updated_at)->toEqual($moved);

    $this->delete(changeLink());
    $this->delete(changeLink())->assertRedirect(changeLink());
    expect($this->appointment->refresh()->status)->toBe(AppointmentStatus::Cancelled);
});

test('from a day before the visit it only goes by phone', function () {
    $this->travelTo(PracticeClock::utc('2027-01-10 09:00'));

    $this->get(changeLink())->assertOk()->assertSee('Please call or send a message.')->assertDontSee('Cancel the appointment')->assertDontSee(changeLink('edit'));
    $this->get(changeLink('edit'))->assertRedirect(changeLink());
    $this->put(changeLink(), ['start' => '2027-01-11T14:00'])->assertRedirect(changeLink());
    $this->delete(changeLink())->assertRedirect(changeLink());

    expect($this->appointment->refresh())->status->toBe(AppointmentStatus::Booked)->starts_at->toEqual(PracticeClock::utc('2027-01-11 09:00'));
});

test('a cancelled appointment does not come back', function () {
    $this->delete(changeLink());

    $this->get(changeLink('edit'))->assertRedirect(changeLink());
    $this->put(changeLink(), ['start' => '2027-01-11T14:00'])->assertRedirect(changeLink());

    expect($this->appointment->refresh())->status->toBe(AppointmentStatus::Cancelled)->starts_at->toEqual(PracticeClock::utc('2027-01-11 09:00'));
});

test('a time that someone else took in the meantime is refused, with the times that are left', function (string $start) {
    Appointment::factory()->for($this->service)->at('2027-01-11 14:30')->create();

    $this->put(changeLink(), ['start' => $start])->assertRedirect(changeLink('edit'));
    $this->get(changeLink('edit'))->assertSee('That time is no longer free.');
    $this->get(changeLink('edit', start: '2027-01-11T14:00'))->assertRedirect(changeLink('edit'));

    expect($this->appointment->refresh()->starts_at)->toEqual(PracticeClock::utc('2027-01-11 09:00'));
})->with(['2027-01-11T14:00', '2027-01-11T03:00', 'nonsense', '']);

test('who turned 18 before the visit can’t move it to before their birthday, because no guardian agreed', function () {
    // 18 on Monday 11 January, the day of the visit, so the form asked for no guardian.
    $this->appointment->update(['date_of_birth' => '2009-01-11', 'starts_at' => PracticeClock::utc('2027-01-18 09:00'), 'ends_at' => PracticeClock::utc('2027-01-18 09:45')]);
    $call = 'For an earlier day, please call or send a message.';

    $this->get(changeLink('edit'))->assertOk()->assertSee('Monday 11 January')->assertDontSee('Monday 4 January')
        ->assertSee($call)->assertDontSee('18th')->assertDontSee('guardian');
    $this->get(changeLink('edit', start: '2027-01-04T14:00'))->assertRedirect(changeLink('edit'));
    $this->put(changeLink(), ['start' => '2027-01-04T14:00'])->assertRedirect(changeLink('edit'));
    expect($this->appointment->refresh()->starts_at)->toEqual(PracticeClock::utc('2027-01-18 09:00'));

    // On the birthday itself they are 18.
    $this->put(changeLink(), ['start' => '2027-01-11T14:00'])->assertSessionHas('moved');
    expect($this->appointment->refresh()->starts_at)->toEqual(PracticeClock::utc('2027-01-11 14:00'));
    $this->get(changeLink('edit'))->assertSee('Monday 11 January')->assertDontSee('Monday 4 January');
});

test('any other visit can move to every free day', function (array $person) {
    $this->appointment->update([...$person, 'starts_at' => PracticeClock::utc('2027-01-18 09:00'), 'ends_at' => PracticeClock::utc('2027-01-18 09:45')]);

    $this->get(changeLink('edit'))->assertSee('Monday 4 January')->assertDontSee('For an earlier day');
    $this->put(changeLink(), ['start' => '2027-01-04T14:00']);

    expect($this->appointment->refresh()->starts_at)->toEqual(PracticeClock::utc('2027-01-04 14:00'));
})->with([
    'with a guardian who agreed' => [['date_of_birth' => '2009-01-11', 'guardian_name' => 'Example Parent', 'guardian_phone' => '560 4321']],
    'under 18 on any day, taken by staff without a guardian' => [['date_of_birth' => '2015-01-11', 'guardian_name' => null]],
    'an adult' => [['date_of_birth' => '2009-01-04', 'guardian_name' => null]],
    'no date of birth, by phone' => [['date_of_birth' => null, 'guardian_name' => null]],
]);

test('nobody changes an appointment without its own link', function () {
    $other = Appointment::factory()->for($this->service)->at('2027-01-11 11:00')->create();
    $address = "/en/appointments/{$other->id}";
    $signature = parse_url(changeLink(), PHP_URL_QUERY);

    foreach ([$address, "{$address}?{$signature}", "{$address}?".parse_url(changeLink('edit'), PHP_URL_QUERY)] as $try) {
        $this->get($try)->assertForbidden();
        $this->get(str_replace($other->id, "{$other->id}/edit", $try))->assertForbidden();
        $this->put($try, ['start' => '2027-01-11T14:00'])->assertForbidden();
        $this->delete($try)->assertForbidden();
    }

    expect($other->refresh())->status->toBe(AppointmentStatus::Booked)->starts_at->toEqual(PracticeClock::utc('2027-01-11 11:00'));
});

test('an old link stops at the visit too, also when that was moved to an earlier day', function () {
    $links = array_map(changeLink(...), ['show', 'edit', 'calendar', 'intake']);
    $this->appointment->update(['starts_at' => PracticeClock::utc('2027-01-06 09:00'), 'ends_at' => PracticeClock::utc('2027-01-06 09:45')]);

    $this->get($links[0])->assertOk();
    $this->travelTo(PracticeClock::utc('2027-01-06 09:01'));

    foreach ($links as $link) {
        $this->get($link)->assertForbidden();
    }
    $this->delete($links[0])->assertForbidden();
});

test('what another app puts behind the link doesn’t break it, and anything else does', function () {
    $this->get(changeLink().'&fbclid=IwAR0example&utm_source=messenger&utm_medium=social&utm_campaign=x')->assertOk();
    $this->get(changeLink().'&other=1')->assertForbidden();
});

test('the link also works at another name of the same site', function () {
    $this->get('https://www.example.com'.parse_url(changeLink(), PHP_URL_PATH).'?'.parse_url(changeLink(), PHP_URL_QUERY))->assertOk();
});

test('three moves an hour is the most, because each one sends an email', function () {
    foreach (['10', '11', '12'] as $hour) {
        $this->put(changeLink(), ['start' => "2027-01-11T{$hour}:00"]);
        // A second tap doesn't count.
        $this->put(changeLink(), ['start' => "2027-01-11T{$hour}:00"]);
        $this->appointment->refresh();
    }

    $this->put(changeLink(), ['start' => '2027-01-11T13:00'])->assertRedirect(changeLink());
    $this->get(changeLink())->assertSee('or try again in an hour.')->assertSee('12:00 PM');
    expect($this->appointment->refresh()->starts_at)->toEqual(PracticeClock::utc('2027-01-11 12:00'));

    // Cancelling is always possible.
    $this->delete(changeLink());
    expect($this->appointment->refresh()->status)->toBe(AppointmentStatus::Cancelled);
});

test('five emails an hour is the most for one address, bookings and moves of all its appointments together', function () {
    $this->appointment->update(['email' => 'booker@example.com']);
    $others = Appointment::factory()->for($this->service)->count(2)->sequence(
        ['starts_at' => PracticeClock::utc('2027-01-18 09:00'), 'ends_at' => PracticeClock::utc('2027-01-18 09:45')],
        ['starts_at' => PracticeClock::utc('2027-01-25 09:00'), 'ends_at' => PracticeClock::utc('2027-01-25 09:45')],
    )->create(['email' => 'Booker@example.com']);
    $move = function (Appointment $appointment, string $start) {
        $this->put(AppointmentLink::to('show', $appointment->refresh(), 'en'), ['start' => $start]);

        return $appointment->refresh()->starts_at->equalTo(PracticeClock::utc($start));
    };
    $book = fn (string $email) => $this->post("/en/book/{$this->service->id}", [
        'start' => '2027-02-01T09:00', 'name' => 'Example Person', 'birth_day' => '14', 'birth_month' => '5', 'birth_year' => '1990', 'phone' => '560 1234', 'email' => $email,
    ]);

    expect($move($this->appointment, '2027-01-11T10:00'))->toBeTrue()
        ->and($move($this->appointment, '2027-01-11T11:00'))->toBeTrue()
        ->and($move($others[0], '2027-01-18T10:00'))->toBeTrue()
        ->and($move($others[0], '2027-01-18T11:00'))->toBeTrue()
        ->and($move($others[1], '2027-01-25T10:00'))->toBeTrue()
        ->and($move($others[1], '2027-01-25T11:00'))->toBeFalse();
    $book('BOOKER@example.com')->assertSessionHas('limited');
    $book('someone@example.com')->assertSessionMissing('limited');

    // Cancelling is always possible.
    $this->delete(AppointmentLink::to('show', $others[1], 'en'));
    expect($others[1]->refresh()->status)->toBe(AppointmentStatus::Cancelled);
});

test('it also works while booking is closed', function () {
    config(['practice.booking.open' => false]);

    $this->put(changeLink(), ['start' => '2027-01-11T14:00']);
    expect($this->appointment->refresh()->starts_at)->toEqual(PracticeClock::utc('2027-01-11 14:00'));

    $this->delete(changeLink());
    expect($this->appointment->refresh()->status)->toBe(AppointmentStatus::Cancelled);
});

test('every step is in the language of the link, and the page says nothing about who comes', function () {
    $steps = [
        [changeLink(locale: 'nl'), 'Afspraak afzeggen', 'zondag 10 januari, 09:00'],
        [changeLink('edit', 'nl'), 'Een andere tijd kiezen', 'maandag 11 januari, 09:00'],
        [changeLink('edit', 'nl', '2027-01-11T14:00'), 'Ja, verzetten', '14:00'],
    ];

    foreach ($steps as [$address, $button, $time]) {
        $page = $this->get($address)->assertOk()->assertSee($button)->assertSee($time)->assertDontSee('Example Person');
        // The language menu leads to the same step.
        preg_match('/hreflang="en" href="([^"]+)"/', $page->getContent(), $english);
        $this->get(html_entity_decode($english[1]))->assertOk();
    }
});

test('the booking form says until when it can be changed', function (string $start, string $words) {
    $this->get("/en/book/{$this->service->id}/details?start={$start}")->assertOk()->assertSee($words);
})->with([
    'next week' => ['2027-01-11T14:00', 'You can move or cancel it yourself until Sunday 10 January, 2:00 PM.'],
    'today' => ['2027-01-04T14:00', 'This is soon, so moving or cancelling it goes by phone.'],
]);
