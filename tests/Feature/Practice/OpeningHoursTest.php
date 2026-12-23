<?php

use App\Enums\StaffRole;
use App\Models\Scheduling\Appointment;
use App\Models\Scheduling\OpeningHour;
use App\Models\Scheduling\Service;
use App\Models\User;
use App\Support\PracticeClock;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(fn () => $this->actingAsStaff());

/** @return array{weekday: int, opens_at: string, closes_at: string} */
function openOn(int $weekday, string $from, string $until): array
{
    return ['weekday' => $weekday, 'opens_at' => $from, 'closes_at' => $until];
}

test('the week is saved as it is on the screen, and shown again', function () {
    opened(6, '09:00', '12:00');

    $this->put(route('practice.hours.update'), ['hours' => [
        openOn(1, '13:00', '17:00'),
        openOn(1, '08:00', '13:00'),
        openOn(2, '08:00', '12:00'),
    ]])->assertRedirect(route('practice.hours.edit', ['practitioner' => practitioner()]));

    $this->get(route('practice.hours.edit'))->assertInertia(fn (Assert $page) => $page
        ->component('practice/hours/Edit')
        ->where('hours', [openOn(1, '08:00', '13:00'), openOn(1, '13:00', '17:00'), openOn(2, '08:00', '12:00')]));
});

test('a week without hours is saved too', function () {
    opened(1, '08:00', '12:00');

    $this->put(route('practice.hours.update'))->assertSessionHasNoErrors();

    expect(OpeningHour::count())->toBe(0);
});

test('hours that are not possible are refused, and nothing changes', function (array $hours, string $field) {
    opened(5, '08:00', '12:00');

    $this->put(route('practice.hours.update'), ['hours' => $hours])->assertSessionHasErrors($field);

    expect(OpeningHour::sole()->weekday)->toBe(5);
})->with([
    'they end before they start' => [[openOn(1, '12:00', '08:00')], 'hours.0.closes_at'],
    'they overlap on one day' => [[openOn(1, '12:00', '17:00'), openOn(2, '08:00', '12:00'), openOn(1, '08:00', '12:15')], 'hours.0.opens_at'],
    'a day that does not exist' => [[openOn(8, '08:00', '12:00')], 'hours.0.weekday'],
    'no time' => [[openOn(1, '08:00', '')], 'hours.0.closes_at'],
]);

test('the boss changes the hours of a colleague, and the own hours stay', function () {
    $colleague = User::factory()->create(['role' => StaffRole::Practitioner]);
    opened(1, '08:00', '12:00');
    opened(2, '08:00', '12:00', $colleague);

    $this->put(route('practice.hours.update'), ['practitioner' => $colleague->id, 'hours' => [openOn(3, '10:00', '19:00')]])
        ->assertRedirect(route('practice.hours.edit', ['practitioner' => $colleague]));

    $this->get(route('practice.hours.edit', ['practitioner' => $colleague]))->assertInertia(fn (Assert $page) => $page
        ->where('practitioner', $colleague->id)->has('practitioners', 2)->where('hours', [openOn(3, '10:00', '19:00')]));
    $this->get(route('practice.hours.edit'))->assertInertia(fn (Assert $page) => $page->where('hours', [openOn(1, '08:00', '12:00')]));
});

test('a practitioner changes only their own hours', function () {
    $boss = practitioner();
    opened(1, '08:00', '12:00', $boss);
    $this->actingAsStaff(StaffRole::Practitioner);

    $this->get(route('practice.hours.edit'))->assertInertia(fn (Assert $page) => $page->has('practitioners', 1)->has('hours', 0));
    $this->get(route('practice.hours.edit', ['practitioner' => $boss]))->assertForbidden();
    $this->put(route('practice.hours.update'), ['practitioner' => $boss->id])->assertForbidden();
    $this->put(route('practice.hours.update'), ['practitioner' => $boss->id + 1000])->assertSessionHasErrors('practitioner');

    expect(OpeningHour::count())->toBe(1);
});

test('after a change of the hours, what no longer fits is on a list and keeps its time', function () {
    $this->travelTo(PracticeClock::utc('2027-01-04 08:00'));
    opened(1, '08:00', '12:00');
    $appointments = Appointment::factory()->for(practitioner(), 'practitioner')->for(Service::factory()->create(['minutes' => 45]));
    $appointments->at('2027-01-11 09:00')->create(['name' => 'Fits Well']);
    $late = $appointments->at('2027-01-11 11:30')->create(['name' => 'Ends Too Late']);
    $appointments->at('2027-01-19 09:00')->create(['name' => 'Wrong Day']);
    $appointments->at('2027-01-19 11:00')->cancelled()->create();
    // Of someone else.
    Appointment::factory()->for(User::factory(), 'practitioner')->at('2027-01-19 09:00')->create();

    $this->get(route('practice.hours.edit'))->assertInertia(fn (Assert $page) => $page
        ->has('outside', 2)
        ->where('outside.0', ['id' => $late->id, 'moment' => 'Monday 11 January, 11:30 AM', 'name' => 'Ends Too Late'])
        ->where('outside.1.name', 'Wrong Day'));
    expect($late->refresh()->starts_at)->toEqual(PracticeClock::utc('2027-01-11 11:30'));
});
