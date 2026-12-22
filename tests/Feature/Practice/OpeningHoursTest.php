<?php

use App\Models\Scheduling\OpeningHour;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(fn () => $this->actingAsStaff());

/** @return array{weekday: int, opens_at: string, closes_at: string} */
function openOn(int $weekday, string $from, string $until): array
{
    return ['weekday' => $weekday, 'opens_at' => $from, 'closes_at' => $until];
}

test('the week is saved as it is on the screen, and shown again', function () {
    OpeningHour::create(openOn(6, '09:00', '12:00'));

    $this->put(route('practice.hours.update'), ['hours' => [
        openOn(1, '13:00', '17:00'),
        openOn(1, '08:00', '13:00'),
        openOn(2, '08:00', '12:00'),
    ]])->assertRedirect(route('practice.hours.edit'));

    $this->get(route('practice.hours.edit'))->assertInertia(fn (Assert $page) => $page
        ->component('practice/hours/Edit')
        ->where('hours', [openOn(1, '08:00', '13:00'), openOn(1, '13:00', '17:00'), openOn(2, '08:00', '12:00')]));
});

test('a week without hours is saved too', function () {
    OpeningHour::create(openOn(1, '08:00', '12:00'));

    $this->put(route('practice.hours.update'))->assertSessionHasNoErrors();

    expect(OpeningHour::count())->toBe(0);
});

test('hours that are not possible are refused, and nothing changes', function (array $hours, string $field) {
    OpeningHour::create(openOn(5, '08:00', '12:00'));

    $this->put(route('practice.hours.update'), ['hours' => $hours])->assertSessionHasErrors($field);

    expect(OpeningHour::sole()->weekday)->toBe(5);
})->with([
    'they end before they start' => [[openOn(1, '12:00', '08:00')], 'hours.0.closes_at'],
    'they overlap on one day' => [[openOn(1, '12:00', '17:00'), openOn(2, '08:00', '12:00'), openOn(1, '08:00', '12:15')], 'hours.0.opens_at'],
    'a day that does not exist' => [[openOn(8, '08:00', '12:00')], 'hours.0.weekday'],
    'no time' => [[openOn(1, '08:00', '')], 'hours.0.closes_at'],
]);
