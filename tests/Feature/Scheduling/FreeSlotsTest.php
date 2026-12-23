<?php

use App\Actions\Scheduling\FindFreeSlots;
use App\Models\Scheduling\Appointment;
use App\Models\Scheduling\Service;
use App\Models\Scheduling\TimeOff;
use App\Models\User;
use App\Support\PracticeClock;

// It is Monday 4 January 2027, a quarter past nine in the morning on Aruba. The practice is open on Mondays, with a break.
beforeEach(function () {
    $this->travelTo(PracticeClock::utc('2027-01-04 09:15'));

    opened(1, '08:00', '12:00');
    opened(1, '13:00', '17:00');

    $this->service = Service::factory()->create(['minutes' => 45]);
});

/** @return array<string, array<string, list<int>>> who is free, by day and start as the clock on Aruba says */
function freeSlots(): array
{
    return app(FindFreeSlots::class)->handle(User::query()->treating()->get(), test()->service->minutes);
}

/** @return list<string> "2027-01-11T08:00" */
function freeStarts(): array
{
    return array_merge(...array_map(array_keys(...), array_values(freeSlots())));
}

test('a start is free when every rule allows it', function (string $start, bool $isFree) {
    Appointment::factory()->for($this->service)->at('2027-01-11 09:00')->create();
    Appointment::factory()->for($this->service)->at('2027-01-11 14:00')->cancelled()->create();
    TimeOff::create(['starts_at' => PracticeClock::utc('2027-01-18 10:00'), 'ends_at' => PracticeClock::utc('2027-01-18 23:59')]);

    expect(in_array(str_replace(' ', 'T', $start), freeStarts()))->toBe($isFree);
})->with([
    'at opening time' => ['2027-01-11 08:00', true],
    'before opening time' => ['2027-01-11 07:45', false],
    'on a day that is closed' => ['2027-01-12 08:00', false],
    'between the steps of a quarter' => ['2027-01-11 08:05', false],
    'the last one that fits before the break' => ['2027-01-11 11:15', true],
    'one that would run into the break' => ['2027-01-11 11:30', false],
    'the last one of the day' => ['2027-01-11 16:15', true],
    'less than four hours from now' => ['2027-01-04 13:00', false],
    'four hours from now' => ['2027-01-04 13:15', true],
    'it ends when an appointment starts' => ['2027-01-11 08:15', true],
    'it ends after an appointment started' => ['2027-01-11 08:30', false],
    'it starts before an appointment ends' => ['2027-01-11 09:30', false],
    'it starts when an appointment ends' => ['2027-01-11 09:45', true],
    'at the time of a cancelled appointment' => ['2027-01-11 14:00', true],
    'before time off that starts in the morning' => ['2027-01-18 09:15', true],
    'one that would run into time off' => ['2027-01-18 09:30', false],
    'during time off' => ['2027-01-18 13:00', false],
]);

test('the days come in order, and a day without room is not there', function () {
    TimeOff::create(['starts_at' => PracticeClock::utc('2027-01-11 00:00'), 'ends_at' => PracticeClock::utc('2027-01-11 23:59')]);

    $slots = freeSlots();
    $starts = array_keys($slots['2027-01-18']);

    expect(array_slice(array_keys($slots), 0, 3))->toBe(['2027-01-04', '2027-01-18', '2027-01-25'])
        ->and([$starts[0], $starts[13], $starts[14]])->toBe(['2027-01-18T08:00', '2027-01-18T11:15', '2027-01-18T13:00']);
});

test('people book at most sixty days ahead', function () {
    // Friday 5 March is the sixtieth day, the Saturday after it is too far.
    opened(5, '08:00', '12:00');
    opened(6, '08:00', '12:00');

    expect(array_key_last(freeSlots()))->toBe('2027-03-05');
});

test('a long service has fewer starts, and one that never fits has none', function () {
    $this->service->minutes = 240;
    expect(freeStarts())->toContain('2027-01-11T08:00', '2027-01-11T13:00')->not->toContain('2027-01-11T08:15');

    $this->service->minutes = 241;
    expect(freeSlots())->toBe([]);
});

test('it takes five queries, however many days, appointments and practitioners there are', function () {
    Appointment::factory()->for($this->service)->at('2027-01-11 09:00')->create();
    Appointment::factory()->for($this->service)->at('2027-01-18 09:00')->create();

    opened(1, '08:00', '12:00', User::factory()->create());

    $this->expectsDatabaseQueryCount(5);

    freeSlots();
});

test('each practitioner has their own hours, appointments and time off, and time off for everyone is for all', function () {
    [$first, $second] = [practitioner(), User::factory()->create()];
    opened(1, '10:00', '15:00', $second);
    Appointment::factory()->for($this->service)->for($first, 'practitioner')->at('2027-01-11 10:00')->create();
    TimeOff::create(['practitioner_id' => $second->id, 'starts_at' => PracticeClock::utc('2027-01-11 14:00'), 'ends_at' => PracticeClock::utc('2027-01-11 18:00')]);
    TimeOff::create(['starts_at' => PracticeClock::utc('2027-01-18 00:00'), 'ends_at' => PracticeClock::utc('2027-01-18 23:59')]);

    $slots = freeSlots();

    expect($slots['2027-01-11'])
        ->toMatchArray(['2027-01-11T08:00' => [$first->id], '2027-01-11T10:00' => [$second->id], '2027-01-11T11:00' => [$first->id, $second->id], '2027-01-11T14:00' => [$first->id]])
        // In the break of one, the other is there; and the starts stay in order.
        ->toHaveKey('2027-01-11T12:15', [$second->id])
        ->and(array_keys($slots['2027-01-11']))->toBe(collect($slots['2027-01-11'])->keys()->sort()->values()->all())
        ->and($slots)->not->toHaveKey('2027-01-18');
});

test('time off that began before today still counts', function () {
    TimeOff::create(['starts_at' => PracticeClock::utc('2027-01-01 00:00'), 'ends_at' => PracticeClock::utc('2027-01-15 23:59')]);

    expect(array_key_first(freeSlots()))->toBe('2027-01-18');
});

test('hours that touch are one stretch, so a visit can go across', function () {
    opened(2, '08:00', '08:30');
    opened(2, '08:30', '09:00');

    expect(array_keys(freeSlots()['2027-01-05']))->toBe(['2027-01-05T08:00', '2027-01-05T08:15']);
});

test('extra hours are free on that date only, and for that practitioner', function () {
    // A Tuesday, when nobody is there otherwise, and the hour after closing time on a Monday.
    practitioner()->extraHours()->create(['date' => '2027-01-12', 'opens_at' => '09:00', 'closes_at' => '10:00']);
    practitioner()->extraHours()->create(['date' => '2027-01-11', 'opens_at' => '17:00', 'closes_at' => '18:00']);
    User::factory()->create();

    $slots = freeSlots();

    expect($slots['2027-01-12'])->toBe(['2027-01-12T09:00' => [practitioner()->id], '2027-01-12T09:15' => [practitioner()->id]])
        ->and($slots)->not->toHaveKey('2027-01-19')
        ->and(array_key_last($slots['2027-01-11']))->toBe('2027-01-11T17:15')
        ->and($slots['2027-01-11'])->toHaveKey('2027-01-11T16:30');
});
