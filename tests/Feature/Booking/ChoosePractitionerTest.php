<?php

use App\Models\Scheduling\Appointment;
use App\Models\Scheduling\OpeningHour;
use App\Models\Scheduling\Service;
use App\Models\User;
use App\Support\AppointmentLink;
use App\Support\PracticeClock;
use Illuminate\Testing\TestResponse;

// It is Monday 4 January 2027, eight in the morning on Aruba. Two people work on Mondays, one a little longer.
beforeEach(function () {
    $this->travelTo(PracticeClock::utc('2027-01-04 08:00'));

    $this->first = User::factory()->create(['name' => 'First Practitioner']);
    $this->second = User::factory()->create(['name' => 'Second Practitioner']);
    opened(1, '08:00', '12:00', $this->first);
    opened(1, '08:00', '17:00', $this->second);

    $this->service = Service::factory()->create(['minutes' => 45]);
});

function bookWith(string $practitioner, string $time = '09:00', string $email = 'person@example.com'): TestResponse
{
    return test()->post('/en/book/'.test()->service->id, [
        'start' => "2027-01-11T{$time}", 'practitioner' => $practitioner, 'name' => 'Example Person',
        'birth_day' => '14', 'birth_month' => '5', 'birth_year' => '1990', 'phone' => '560 1234', 'email' => $email,
    ]);
}

test('it starts at Doesn’t matter, with the times of both', function () {
    $this->get("/en/book/{$this->service->id}")->assertOk()
        ->assertSeeInOrder(['With whom?', 'aria-current="true"', 'Doesn’t matter', 'First Practitioner', 'Second Practitioner', 'Monday 11 January', '8:00 AM', '4:15 PM'], escape: false);
});

test('with someone chosen only their times are there, all the way to the appointment', function () {
    $address = "/en/book/{$this->service->id}?practitioner={$this->first->id}";
    $details = "/en/book/{$this->service->id}/details?start=2027-01-11T09%3A00&practitioner={$this->first->id}";

    $this->get($address)->assertOk()->assertSee('11:15 AM')->assertDontSee('4:15 PM')
        ->assertSee(url($details))
        ->assertSee(url("/nl/book/{$this->service->id}?practitioner={$this->first->id}"));
    $this->get($details)->assertOk()->assertSee('With First Practitioner')
        ->assertSee(url($address))
        ->assertSee('name="practitioner" value="'.$this->first->id.'"', escape: false);
    // Only the other one is there in the afternoon.
    bookWith((string) $this->first->id, '16:00')->assertRedirect($address);

    $this->followingRedirects();
    bookWith((string) $this->first->id)->assertOk()->assertSee('With First Practitioner');
    expect(Appointment::sole()->practitioner_id)->toBe($this->first->id);
});

test('when it doesn’t matter, whoever has the fewest appointments that day gets it', function () {
    Appointment::factory()->for($this->first, 'practitioner')->at('2027-01-11 11:00')->create();
    // A day before or after, and a cancelled one, don't count.
    Appointment::factory()->for($this->second, 'practitioner')->count(2)->sequence(
        ['starts_at' => PracticeClock::utc('2027-01-18 09:00'), 'ends_at' => PracticeClock::utc('2027-01-18 09:45')],
        ['starts_at' => PracticeClock::utc('2027-01-04 09:00'), 'ends_at' => PracticeClock::utc('2027-01-04 09:45')],
    )->create();
    Appointment::factory()->for($this->second, 'practitioner')->at('2027-01-11 14:00')->cancelled()->create();

    $this->followingRedirects();
    bookWith('')->assertOk()->assertSee('With Second Practitioner');
    // At the same time only the other one is left, and then nobody.
    $this->followingRedirects();
    bookWith('', email: 'second@example.com')->assertOk()->assertSee('With First Practitioner');
    $this->followingRedirects();
    bookWith('', email: 'third@example.com')->assertOk()->assertSee('That time is no longer free.');
});

test('it is never someone who has no time then, however quiet their day', function () {
    Appointment::factory()->for($this->second, 'practitioner')->at('2027-01-11 14:00')->create();

    // In the afternoon only the second one is there.
    $this->followingRedirects();
    bookWith('', '16:00')->assertOk()->assertSee('With Second Practitioner');
});

test('visitors see no choice while one person does the service, or has any time', function (Closure $change) {
    $change->call($this);

    $this->get("/en/book/{$this->service->id}")->assertOk()->assertSee('Monday 11 January')->assertDontSee('With whom?')->assertDontSee('Second Practitioner');
})->with([
    'one does it' => fn () => $this->service->practitioners()->detach($this->second),
    'one left' => fn () => $this->second->update(['is_active' => false]),
    'one never treats' => fn () => $this->second->update(['role' => 'owner']),
    'one has no hours' => fn () => OpeningHour::query()->where('practitioner_id', $this->second->id)->delete(),
]);

test('an old address with someone who left shows everyone’s times, and books nothing with them', function () {
    $this->second->update(['is_active' => false]);

    $this->get("/en/book/{$this->service->id}?practitioner={$this->second->id}")->assertOk()->assertSee('Monday 11 January');
    $this->get("/en/book/{$this->service->id}?practitioner[]=x")->assertOk();
    bookWith((string) $this->second->id)->assertRedirect();
    bookWith('nonsense')->assertRedirect();

    expect(Appointment::count())->toBe(0);
});

test('whoever moves an appointment stays with the same practitioner', function () {
    $appointment = Appointment::factory()->for($this->service)->for($this->first, 'practitioner')->at('2027-01-11 09:00')->create();

    $this->get(AppointmentLink::to('edit', $appointment, 'en'))->assertOk()->assertSee('11:15 AM')->assertDontSee('4:15 PM');
    $this->put(AppointmentLink::to('show', $appointment, 'en'), ['start' => '2027-01-11T16:00']);
    expect($appointment->refresh()->starts_at)->toEqual(PracticeClock::utc('2027-01-11 09:00'));

    $this->first->update(['is_active' => false]);
    $this->get(AppointmentLink::to('edit', $appointment, 'en'))->assertOk()->assertSee('There is no free time in the coming weeks.');
});
