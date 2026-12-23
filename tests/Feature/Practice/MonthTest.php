<?php

use App\Enums\StaffRole;
use App\Models\Scheduling\Appointment;
use App\Models\Scheduling\ExtraHours;
use App\Models\Scheduling\TimeOff;
use App\Models\User;
use App\Support\PracticeClock;
use Inertia\Testing\AssertableInertia as Assert;

// It is Monday 4 January 2027, eight in the morning on Aruba.
beforeEach(function () {
    $this->travelTo(PracticeClock::utc('2027-01-04 08:00'));
    $this->actingAsStaff();
    $this->month = route('practice.calendar', ['view' => 'month', 'date' => '2027-01-31']);
});

test('a month is whole weeks, and says how many come but not who', function () {
    opened(1, '08:00', '12:00');
    Appointment::factory()->for(practitioner(), 'practitioner')->at('2027-01-11 09:00')->create(['name' => 'Example Person']);
    Appointment::factory()->for(practitioner(), 'practitioner')->at('2027-01-11 10:00')->create();

    $this->get($this->month)->assertOk()->assertDontSee('Example Person')->assertInertia(fn (Assert $page) => $page
        ->component('practice/Month')->where('title', 'January 2027')->where('canPlan', true)
        // Not March, which a month after 31 January would be.
        ->where('previous', '2026-12-31')->where('next', '2027-02-28')
        ->has('days', 35)->where('days.0.date', '2026-12-28')->where('days.0.past', true)->where('days.34.date', '2027-01-31')
        ->where('days.7.past', false)->where('days.7.today', true)
        ->where('days.14.date', '2027-01-11')->where('days.14.booked', 2)->has('days.14.open', 1)->missing('days.14.appointments'));
});

test('extra hours are opened for one date, and closed again', function () {
    $hours = ['date' => '2027-01-16', 'opens_at' => '09:00', 'closes_at' => '12:00'];

    $this->from($this->month)->post(route('practice.extra-hours.store'), $hours)->assertRedirect($this->month);
    // A second tap adds nothing; another end changes it.
    $this->post(route('practice.extra-hours.store'), [...$hours, 'closes_at' => '13:00'])->assertSessionHasNoErrors();

    $extra = ExtraHours::sole();
    $this->get($this->month)->assertInertia(fn (Assert $page) => $page
        ->where('days.19.extra', [['id' => $extra->id, 'start' => 540, 'minutes' => 240]])
        ->where('days.19.open', [['start' => 540, 'minutes' => 240]])
        ->has('days.26.open', 0));

    $this->from($this->month)->delete(route('practice.extra-hours.destroy', $extra))->assertRedirect($this->month);
    expect(ExtraHours::count())->toBe(0);
});

test('extra hours that are not possible are refused', function (array $change, string $field) {
    $this->post(route('practice.extra-hours.store'), [...['date' => '2027-01-16', 'opens_at' => '09:00', 'closes_at' => '12:00'], ...$change])
        ->assertSessionHasErrors($field);

    expect(ExtraHours::count())->toBe(0);
})->with([
    'they end before they start' => [['closes_at' => '08:00'], 'closes_at'],
    'no date' => [['date' => ''], 'date'],
    'nobody who works here' => [['practitioner' => 0], 'practitioner'],
]);

test('a practitioner sees the month of a colleague, and plans only their own', function () {
    $boss = practitioner();
    $theirs = $boss->extraHours()->create(['date' => '2027-01-16', 'opens_at' => '09:00', 'closes_at' => '12:00']);
    $hours = ['date' => '2027-01-23', 'opens_at' => '09:00', 'closes_at' => '12:00'];
    $this->actingAsStaff(StaffRole::Practitioner);

    $this->get($this->month)->assertInertia(fn (Assert $page) => $page->where('canPlan', true)->has('days.19.extra', 0));
    $this->get("{$this->month}&practitioner={$boss->id}")->assertInertia(fn (Assert $page) => $page->where('canPlan', false)->has('days.19.extra', 1));

    $this->post(route('practice.extra-hours.store'), [...$hours, 'practitioner' => $boss->id])->assertForbidden();
    $this->delete(route('practice.extra-hours.destroy', $theirs))->assertForbidden();
    $this->post(route('practice.extra-hours.store'), $hours)->assertSessionHasNoErrors();

    expect(ExtraHours::count())->toBe(2)->and($boss->extraHours()->count())->toBe(1);
});

test('the boss opens extra hours for a colleague', function () {
    $colleague = User::factory()->create(['role' => StaffRole::Practitioner]);

    $this->post(route('practice.extra-hours.store'), ['practitioner' => $colleague->id, 'date' => '2027-01-16', 'opens_at' => '09:00', 'closes_at' => '12:00'])
        ->assertSessionHasNoErrors();

    expect(ExtraHours::sole()->practitioner_id)->toBe($colleague->id);
});

test('extra hours in a year that was typed wrong are refused', function () {
    $this->post(route('practice.extra-hours.store'), ['date' => '0027-01-16', 'opens_at' => '09:00', 'closes_at' => '12:00'])
        ->assertSessionHasErrors('date');

    expect(ExtraHours::count())->toBe(0);
});

test('blocking a day says how many are still booked then', function () {
    foreach (['09:00', '10:00'] as $time) {
        Appointment::factory()->for(practitioner(), 'practitioner')->at("2027-01-11 {$time}")->create();
    }

    $this->from($this->month)->post(route('practice.time-off.store'), ['starts_at' => '2027-01-11T00:00', 'ends_at' => '2027-01-11T23:59'])
        ->assertRedirect($this->month)
        ->assertInertiaFlash('toast.type', 'warning')
        ->assertInertiaFlash('toast.message', 'Time off added, but 2 appointments are still booked then. Move or cancel them: they are on the page Opening hours.');
    $this->post(route('practice.time-off.store'), ['starts_at' => '2027-01-12T00:00', 'ends_at' => '2027-01-12T23:59'])
        ->assertInertiaFlash('toast.type', 'success');

    expect(TimeOff::count())->toBe(2)->and(Appointment::query()->standing()->count())->toBe(2);
});
