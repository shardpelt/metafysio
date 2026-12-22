<?php

use App\Models\Scheduling\TimeOff;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->actingAsStaff();
    $this->travelTo('2026-12-22 12:00');
});

test('time off is typed as the clock on Aruba says, four hours behind UTC', function () {
    $this->post(route('practice.time-off.store'), [
        'starts_at' => '2026-12-24T09:00',
        'ends_at' => '2026-12-24T23:59',
        'note' => 'Course',
    ])->assertRedirect(route('practice.hours.edit'));

    $this->assertDatabaseHas('time_off', ['starts_at' => '2026-12-24 13:00:00+00', 'ends_at' => '2026-12-25 03:59:00+00']);

    $this->get(route('practice.hours.edit'))->assertInertia(fn (Assert $page) => $page
        ->where('timeOff.0.from', 'Thu 24 Dec 2026, 09:00')
        ->where('timeOff.0.until', 'Thu 24 Dec 2026, 23:59')
        ->where('timeOff.0.note', 'Course'));
});

test('time off is on the list until it is over, the first one first', function () {
    foreach (['later' => ['+2 days', '+3 days'], 'over' => ['-2 days', '-1 minute'], 'now' => ['-1 day', '+1 day']] as $note => [$from, $until]) {
        TimeOff::create(['starts_at' => now()->modify($from), 'ends_at' => now()->modify($until), 'note' => $note]);
    }

    $this->get(route('practice.hours.edit'))->assertInertia(fn (Assert $page) => $page
        ->has('timeOff', 2)
        ->where('timeOff.0.note', 'now')
        ->where('timeOff.1.note', 'later'));
});

test('time off can be removed', function () {
    $timeOff = TimeOff::create(['starts_at' => now(), 'ends_at' => now()->addDay()]);

    $this->delete(route('practice.time-off.destroy', $timeOff))->assertRedirect(route('practice.hours.edit'));

    expect(TimeOff::count())->toBe(0);
});

test('time off that is not possible is refused', function (array $times, string $field) {
    $this->post(route('practice.time-off.store'), $times)->assertSessionHasErrors($field);

    expect(TimeOff::count())->toBe(0);
})->with([
    'it ends before it starts' => [['starts_at' => '2026-12-24T09:00', 'ends_at' => '2026-12-24T08:00'], 'ends_at'],
    'a day is missing' => [['starts_at' => 'T00:00', 'ends_at' => '2026-12-24T08:00'], 'starts_at'],
]);
