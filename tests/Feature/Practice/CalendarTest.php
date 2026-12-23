<?php

use App\Models\Scheduling\Appointment;
use App\Models\Scheduling\Service;
use App\Models\Scheduling\TimeOff;
use App\Models\User;
use App\Support\PracticeClock;
use Inertia\Testing\AssertableInertia as Assert;

// It is Monday 4 January 2027, eight in the morning on Aruba.
beforeEach(function () {
    $this->travelTo(PracticeClock::utc('2027-01-04 08:00'));
    $this->service = Service::factory()->create(['name' => ['en' => 'First visit'], 'minutes' => 45]);
    $this->actingAsStaff();
});

test('the week starts on Monday and has each appointment on its day, in minutes since midnight on Aruba', function () {
    $appointments = Appointment::factory()->for($this->service);
    $appointments->at('2027-01-06 09:30')->create(['name' => 'Example Person']);
    // Already the next day in UTC.
    $appointments->at('2027-01-10 21:00')->create(['name' => 'Late Person']);
    $appointments->at('2027-01-11 00:00')->create(['name' => 'Next Week']);
    $appointments->at('2027-01-07 09:30')->cancelled()->create(['name' => 'Not Coming']);

    $this->get(route('practice.calendar', ['date' => '2027-01-08']))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('practice/Calendar')
        ->where('title', '4 January – 10 January 2027')
        ->where('previous', '2027-01-01')->where('next', '2027-01-15')
        ->has('days', 7)
        ->where('days.0.date', '2027-01-04')->where('days.0.today', true)
        ->has('days.2.appointments', 1)
        ->where('days.2.appointments.0', fn ($appointment) => collect($appointment)->except('id')->all() === [
            'time' => '9:30 AM', 'start' => 570, 'minutes' => 45, 'name' => 'Example Person', 'service' => 'First visit', 'status' => 'booked',
        ])
        ->has('days.3.appointments', 0)
        ->where('days.6.appointments.0.name', 'Late Person')->where('days.6.appointments.0.start', 21 * 60));
});

test('it shows the opening hours, and the part of time off that falls on a day', function () {
    opened(2, '08:00', '12:00');
    TimeOff::create(['starts_at' => PracticeClock::utc('2027-01-05 10:00'), 'ends_at' => PracticeClock::utc('2027-01-06 09:00'), 'note' => 'Course']);

    $this->get(route('practice.calendar'))->assertInertia(fn (Assert $page) => $page
        ->where('days.1.open', [['start' => 480, 'minutes' => 240]])
        ->where('days.1.off.0.start', 600)->where('days.1.off.0.minutes', 840)->where('days.1.off.0.note', 'Course')
        ->where('days.2.off.0.start', 0)->where('days.2.off.0.minutes', 540)
        ->where('days.2.off.0.from', 'Tue 5 Jan, 10:00 AM')->where('days.2.off.0.until', 'Wed 6 Jan, 9:00 AM')
        ->where('days.3.off', [])->where('days.0.off', []));
});

test('a day is one day, and a wrong address is refused', function () {
    $this->get(route('practice.calendar', ['view' => 'day', 'date' => '2027-01-31']))->assertInertia(fn (Assert $page) => $page
        ->has('days', 1)->where('title', 'Sunday 31 January 2027')->where('next', '2027-02-01'));

    $this->get(route('practice.calendar', ['date' => 'tomorrow']))->assertSessionHasErrors('date');
    $this->get(route('practice.calendar', ['date' => '0000-01-01']))->assertSessionHasErrors('date');
});

test('today lists who comes today', function () {
    Appointment::factory()->for($this->service)->at('2027-01-04 14:00')->create(['name' => 'Second Person']);
    Appointment::factory()->for($this->service)->at('2027-01-04 09:00')->create(['name' => 'First Person']);
    Appointment::factory()->for($this->service)->at('2027-01-05 09:00')->create();

    $this->get(route('practice.today'))->assertInertia(fn (Assert $page) => $page
        ->has('appointments', 2)->where('appointments.0.name', 'First Person')->where('appointments.1.time', '2:00 PM'));
});

test('everyone starts at their own calendar, and can open that of a colleague', function () {
    $colleague = User::factory()->create();
    opened(1, '10:00', '15:00', $colleague);
    Appointment::factory()->for($colleague, 'practitioner')->at('2027-01-04 11:00')->create(['name' => 'Theirs']);

    $this->get(route('practice.calendar'))->assertInertia(fn (Assert $page) => $page
        ->where('practitioner', auth()->id())->has('practitioners', 2)->has('days.0.appointments', 0)->has('days.0.open', 0));
    $this->get(route('practice.calendar', ['practitioner' => $colleague]))->assertInertia(fn (Assert $page) => $page
        ->where('practitioner', $colleague->id)->where('days.0.appointments.0.name', 'Theirs')->has('days.0.open', 1));
    $this->get(route('practice.today'))->assertInertia(fn (Assert $page) => $page->has('appointments', 0));
});
