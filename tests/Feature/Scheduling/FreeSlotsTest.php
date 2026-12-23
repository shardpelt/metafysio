<?php

use App\Actions\Scheduling\FindFreeSlots;
use App\Models\Scheduling\Appointment;
use App\Models\Scheduling\OpeningHour;
use App\Models\Scheduling\Service;
use App\Models\Scheduling\TimeOff;
use App\Support\PracticeClock;

// It is Monday 4 January 2027, a quarter past nine in the morning on Aruba. The practice is open on Mondays, with a break.
beforeEach(function () {
    $this->travelTo(PracticeClock::utc('2027-01-04 09:15'));

    OpeningHour::create(['weekday' => 1, 'opens_at' => '08:00', 'closes_at' => '12:00']);
    OpeningHour::create(['weekday' => 1, 'opens_at' => '13:00', 'closes_at' => '17:00']);

    $this->service = Service::factory()->create(['minutes' => 45]);
});

/** @return list<string> the free starts as the clock on Aruba says, "2027-01-11 08:00" */
function freeSlots(Service $service): array
{
    return collect(app(FindFreeSlots::class)->handle($service->minutes))
        ->flatten()
        ->map(fn ($start) => PracticeClock::local($start)->format('Y-m-d H:i'))
        ->all();
}

test('a start is free when every rule allows it', function (string $start, bool $isFree) {
    Appointment::factory()->for($this->service)->at('2027-01-11 09:00')->create();
    Appointment::factory()->for($this->service)->at('2027-01-11 14:00')->cancelled()->create();
    TimeOff::create(['starts_at' => PracticeClock::utc('2027-01-18 10:00'), 'ends_at' => PracticeClock::utc('2027-01-18 23:59')]);

    expect(in_array($start, freeSlots($this->service)))->toBe($isFree);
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

    $slots = app(FindFreeSlots::class)->handle($this->service->minutes);

    expect(array_slice(array_keys($slots), 0, 3))->toBe(['2027-01-04', '2027-01-18', '2027-01-25'])
        ->and(PracticeClock::local($slots['2027-01-18'][0])->format('H:i'))->toBe('08:00')
        ->and(PracticeClock::local($slots['2027-01-18'][13])->format('H:i'))->toBe('11:15')
        ->and(PracticeClock::local($slots['2027-01-18'][14])->format('H:i'))->toBe('13:00');
});

test('people book at most sixty days ahead', function () {
    // Friday 5 March is the sixtieth day, the Saturday after it is too far.
    OpeningHour::create(['weekday' => 5, 'opens_at' => '08:00', 'closes_at' => '12:00']);
    OpeningHour::create(['weekday' => 6, 'opens_at' => '08:00', 'closes_at' => '12:00']);

    expect(array_key_last(app(FindFreeSlots::class)->handle($this->service->minutes)))->toBe('2027-03-05');
});

test('a long service has fewer starts, and one that never fits has none', function () {
    $this->service->minutes = 240;
    expect(freeSlots($this->service))->toContain('2027-01-11 08:00', '2027-01-11 13:00')->not->toContain('2027-01-11 08:15');

    $this->service->minutes = 241;
    expect(freeSlots($this->service))->toBe([]);
});

test('it takes three queries, however many days and appointments there are', function () {
    Appointment::factory()->for($this->service)->at('2027-01-11 09:00')->create();
    Appointment::factory()->for($this->service)->at('2027-01-18 09:00')->create();

    $this->expectsDatabaseQueryCount(3);

    app(FindFreeSlots::class)->handle($this->service->minutes);
});
