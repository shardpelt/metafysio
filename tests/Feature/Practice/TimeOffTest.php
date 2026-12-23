<?php

use App\Enums\Scheduling\AppointmentStatus;
use App\Enums\StaffRole;
use App\Models\Scheduling\Appointment;
use App\Models\Scheduling\Service;
use App\Models\Scheduling\TimeOff;
use App\Models\User;
use App\Support\PracticeClock;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->actingAsStaff();
    $this->travelTo('2026-12-22 12:00');
});

test('time off is typed as the clock on Aruba says, four hours behind UTC', function () {
    $this->from(route('practice.hours.edit'))->post(route('practice.time-off.store'), [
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

    $this->from(route('practice.hours.edit'))->delete(route('practice.time-off.destroy', $timeOff))->assertRedirect(route('practice.hours.edit'));

    expect(TimeOff::count())->toBe(0);
});

test('time off that is not possible is refused', function (array $times, string $field) {
    $this->post(route('practice.time-off.store'), $times)->assertSessionHasErrors($field);

    expect(TimeOff::count())->toBe(0);
})->with([
    'it ends before it starts' => [['starts_at' => '2026-12-24T09:00', 'ends_at' => '2026-12-24T08:00'], 'ends_at'],
    'a day is missing' => [['starts_at' => 'T00:00', 'ends_at' => '2026-12-24T08:00'], 'starts_at'],
    'the year of the start is "26"' => [['starts_at' => '0026-12-24T00:00', 'ends_at' => '2026-12-24T23:59'], 'starts_at'],
    'the year of the end is "2207"' => [['starts_at' => '2026-12-24T00:00', 'ends_at' => '2207-01-04T23:59'], 'ends_at'],
]);

test('time off shows which appointments are in the way', function () {
    $appointments = Appointment::factory()->for(Service::factory()->create(['minutes' => 60]));
    $appointments->at('2026-12-24 11:00')->create(['name' => 'Second Person']);
    // Starts before the time off, but isn't over yet.
    $appointments->at('2026-12-24 08:30')->create(['name' => 'First Person']);
    // Touching is not in the way.
    $appointments->at('2026-12-24 07:30')->create();
    $appointments->at('2026-12-24 12:00')->create();
    $appointments->at('2026-12-24 09:30')->cancelled()->create();
    // What is over needs nothing any more, whether or not someone wrote down that they came.
    $appointments->at('2026-12-21 09:00')->create();
    $appointments->at('2026-12-22 14:00')->create(['status' => AppointmentStatus::Missed]);

    TimeOff::create(['starts_at' => PracticeClock::utc('2026-12-21 08:00'), 'ends_at' => PracticeClock::utc('2026-12-22 18:00')]);
    TimeOff::create(['starts_at' => PracticeClock::utc('2026-12-24 09:00'), 'ends_at' => PracticeClock::utc('2026-12-24 12:00')]);

    $this->get(route('practice.hours.edit'))->assertInertia(fn (Assert $page) => $page
        ->has('timeOff.0.inTheWay', 0)
        ->has('timeOff.1.inTheWay', 2)
        ->where('timeOff.1.inTheWay.0.name', 'First Person')
        ->where('timeOff.1.inTheWay.1.moment', 'Thursday 24 December, 11:00 AM'));
});

test('time off is for one practitioner, or for everyone when the boss says so', function () {
    $colleague = User::factory()->withTwoFactor()->create(['role' => StaffRole::Practitioner]);
    $times = ['starts_at' => '2026-12-24T09:00', 'ends_at' => '2026-12-24T12:00'];

    $this->post(route('practice.time-off.store'), $times)->assertSessionHasNoErrors();
    $this->post(route('practice.time-off.store'), [...$times, 'practitioner' => $colleague->id])->assertSessionHasNoErrors();
    $this->post(route('practice.time-off.store'), [...$times, 'everyone' => '1'])->assertSessionHasNoErrors();
    expect(TimeOff::query()->orderBy('created_at')->orderBy('id')->pluck('practitioner_id')->all())->toBe([practitioner()->id, $colleague->id, null]);

    $this->get(route('practice.hours.edit', ['practitioner' => $colleague]))->assertInertia(fn (Assert $page) => $page
        ->has('timeOff', 2)->where('timeOff', fn ($timeOff) => $timeOff->pluck('everyone')->sort()->values()->all() === [false, true]));

    // The colleague decides about themselves, and not about the others.
    $this->actingAs($colleague->refresh());
    $this->post(route('practice.time-off.store'), [...$times, 'everyone' => '1'])->assertForbidden();
    $this->post(route('practice.time-off.store'), [...$times, 'practitioner' => practitioner()->id])->assertForbidden();
    foreach (TimeOff::all() as $timeOff) {
        $answer = $this->delete(route('practice.time-off.destroy', $timeOff));
        $timeOff->practitioner_id === $colleague->id ? $answer->assertRedirect() : $answer->assertForbidden();
    }
    expect(TimeOff::count())->toBe(2);
});

test('only appointments of who is away are in the way', function () {
    $colleague = User::factory()->create();
    foreach ([practitioner(), $colleague] as $who) {
        Appointment::factory()->for($who, 'practitioner')->at('2026-12-24 10:00')->create(['name' => $who->name]);
    }
    $times = ['starts_at' => PracticeClock::utc('2026-12-24 09:00'), 'ends_at' => PracticeClock::utc('2026-12-24 12:00')];

    expect(TimeOff::create([...$times, 'practitioner_id' => $colleague->id])->inTheWay()->pluck('name')->all())->toBe([$colleague->name])
        ->and(TimeOff::create($times)->inTheWay())->toHaveCount(2);
});
