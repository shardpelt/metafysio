<?php

use App\Enums\Scheduling\AppointmentStatus;
use App\Mail\AppointmentMail;
use App\Models\Scheduling\Appointment;
use App\Models\Scheduling\Service;
use App\Support\PracticeClock;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia as Assert;

// It is Monday 4 January 2027, eight in the morning on Aruba.
beforeEach(function () {
    $this->travelTo(PracticeClock::utc('2027-01-04 08:00'));
    Mail::fake();
    $this->service = Service::factory()->create(['name' => ['en' => 'First visit'], 'minutes' => 45, 'price' => '120.00']);
    $this->actingAsStaff();
});

function appointmentAt(string $at, array $details = []): Appointment
{
    return Appointment::factory()->for(test()->service)->at($at)->create(['email' => 'booker@example.com', ...$details]);
}

test('staff see everything about an appointment', function () {
    $appointment = appointmentAt('2027-01-11 09:00', ['name' => 'Example Person', 'date_of_birth' => '1990-05-14', 'phone' => '560 1234', 'guardian_name' => 'Example Parent']);

    $this->get(route('practice.appointments.show', $appointment))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('practice/appointments/Show')
        ->where('appointment.moment', 'Monday 11 January 2027, 9:00 AM')
        ->where('appointment.service', 'First visit')->where('appointment.price', '120.00')
        ->where('appointment.name', 'Example Person')->where('appointment.date_of_birth', '14 May 1990')
        ->where('appointment.phone', '560 1234')->where('appointment.guardian_name', 'Example Parent')
        ->where('next', ['cancelled']));
});

test('staff move it to any time, and the booker gets an email', function () {
    $appointment = appointmentAt('2027-01-04 09:00');

    $this->get(route('practice.appointments.edit', $appointment))
        ->assertInertia(fn (Assert $page) => $page
            ->where('date', '2027-01-04')->where('time', '09:00')
            // The layout shows the name of the app, which a page could overwrite.
            ->where('name', config('app.name')));
    // Sunday evening, when the practice is closed.
    $this->put(route('practice.appointments.update', $appointment), ['date' => '2027-01-10', 'time' => '20:10'])
        ->assertRedirect(route('practice.appointments.show', $appointment));

    expect($appointment->refresh()->starts_at)->toEqual(PracticeClock::utc('2027-01-10 20:10'));
    Mail::assertQueued(AppointmentMail::class, 1);
});

test('only another appointment is in the way', function () {
    appointmentAt('2027-01-11 10:00');
    $appointment = appointmentAt('2027-01-11 09:00');

    $this->put(route('practice.appointments.update', $appointment), ['date' => '2027-01-11', 'time' => '09:30'])
        ->assertSessionHasErrors(['time' => 'Another appointment is in the way. Choose another time.']);

    expect($appointment->refresh()->starts_at)->toEqual(PracticeClock::utc('2027-01-11 09:00'));
    Mail::assertNothingQueued();
});

test('a year that was typed wrong is refused', function () {
    $this->put(route('practice.appointments.update', appointmentAt('2027-01-11 09:00')), ['date' => '0027-01-11', 'time' => '09:00'])
        ->assertSessionHasErrors('date');
});

test('what became of an appointment', function (string $at, AppointmentStatus $from, AppointmentStatus $to, bool $allowed) {
    $appointment = appointmentAt($at, ['status' => $from]);

    $answer = $this->put(route('practice.appointments.status.update', $appointment), ['status' => $to->value]);

    $allowed ? $answer->assertRedirect(route('practice.appointments.show', $appointment)) : $answer->assertConflict();
    expect($appointment->refresh()->status)->toBe($allowed ? $to : $from);
})->with([
    'attended, on the day itself, also a little early' => ['2027-01-04 09:00', AppointmentStatus::Booked, AppointmentStatus::Attended, true],
    'missed' => ['2027-01-03 09:00', AppointmentStatus::Booked, AppointmentStatus::Missed, true],
    'not before the day' => ['2027-01-05 00:00', AppointmentStatus::Booked, AppointmentStatus::Attended, false],
    'the wrong button' => ['2027-01-04 07:00', AppointmentStatus::Missed, AppointmentStatus::Attended, true],
    'undone' => ['2027-01-04 07:00', AppointmentStatus::Attended, AppointmentStatus::Booked, true],
    'cancelled' => ['2027-01-11 09:00', AppointmentStatus::Booked, AppointmentStatus::Cancelled, true],
    'cancelled is final' => ['2027-01-11 09:00', AppointmentStatus::Cancelled, AppointmentStatus::Booked, false],
    'someone who came did not cancel' => ['2027-01-04 07:00', AppointmentStatus::Attended, AppointmentStatus::Cancelled, false],
]);

test('the booker hears that it is cancelled, but nothing about a visit that is over', function () {
    $status = fn (Appointment $appointment, string $status) => $this->put(route('practice.appointments.status.update', $appointment), ['status' => $status])->assertRedirect();

    $status(appointmentAt('2027-01-04 07:00'), 'attended');
    $status(appointmentAt('2027-01-04 06:00'), 'cancelled');
    Mail::assertNothingQueued();

    $status(appointmentAt('2027-01-04 09:00'), 'cancelled');
    Mail::assertQueued(AppointmentMail::class, 1);
});

test('only one that is booked can be moved', function () {
    $appointment = appointmentAt('2027-01-11 09:00', ['status' => AppointmentStatus::Cancelled]);

    $this->get(route('practice.appointments.edit', $appointment))->assertRedirect(route('practice.appointments.show', $appointment));
    $this->put(route('practice.appointments.update', $appointment), ['date' => '2027-01-12', 'time' => '09:00'])->assertConflict();
});
