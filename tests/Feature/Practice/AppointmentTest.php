<?php

use App\Enums\Scheduling\AppointmentStatus;
use App\Mail\AppointmentMail;
use App\Models\Scheduling\Appointment;
use App\Models\Scheduling\Service;
use App\Models\User;
use App\Support\PracticeClock;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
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

/** Sent from a page that shows the appointment as it is now. */
function putAsSeen(string $route, Appointment $appointment, array $values): TestResponse
{
    return test()->put(route("practice.appointments.{$route}", $appointment), [...$values, 'seen' => $appointment->fresh()->version()]);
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
    putAsSeen('update', $appointment, ['date' => '2027-01-10', 'time' => '20:10'])
        ->assertRedirect(route('practice.appointments.show', $appointment));

    expect($appointment->refresh()->starts_at)->toEqual(PracticeClock::utc('2027-01-10 20:10'));
    Mail::assertQueued(AppointmentMail::class, 1);
});

test('only another appointment is in the way', function () {
    appointmentAt('2027-01-11 10:00');
    $appointment = appointmentAt('2027-01-11 09:00');

    putAsSeen('update', $appointment, ['date' => '2027-01-11', 'time' => '09:30'])
        ->assertSessionHasErrors(['time' => 'Another appointment is in the way. Choose another time.']);

    expect($appointment->refresh()->starts_at)->toEqual(PracticeClock::utc('2027-01-11 09:00'));
    Mail::assertNothingQueued();
});

test('a year that was typed wrong is refused', function (string $date) {
    putAsSeen('update', appointmentAt('2027-01-11 09:00'), ['date' => $date, 'time' => '09:00'])
        ->assertSessionHasErrors('date');
})->with(['0027-01-11', '2207-01-11']);

test('what became of an appointment', function (string $at, AppointmentStatus $from, AppointmentStatus $to, bool $allowed) {
    $appointment = appointmentAt($at, ['status' => $from]);

    $answer = putAsSeen('status.update', $appointment, ['status' => $to->value]);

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
    $status = fn (Appointment $appointment, string $status) => putAsSeen('status.update', $appointment, ['status' => $status])->assertRedirect();

    $status(appointmentAt('2027-01-04 07:00'), 'attended');
    $status(appointmentAt('2027-01-04 06:00'), 'cancelled');
    Mail::assertNothingQueued();

    $status(appointmentAt('2027-01-04 09:00'), 'cancelled');
    Mail::assertQueued(AppointmentMail::class, 1);
});

test('what was changed since staff opened the page stays as it is, and they see how it is now', function () {
    $appointment = appointmentAt('2027-01-11 09:00');
    $this->get(route('practice.appointments.edit', $appointment))->assertInertia(fn (Assert $page) => $page->where('seen', $appointment->updated_at->unix()));
    $this->get(route('practice.appointments.show', $appointment))->assertInertia(fn (Assert $page) => $page->where('appointment.seen', $appointment->updated_at->unix()));
    $seen = ['seen' => $appointment->updated_at->unix()];

    // The booker moves it a week, through the link.
    $this->travel(5)->minutes();
    $appointment->update(['starts_at' => PracticeClock::utc('2027-01-18 14:00'), 'ends_at' => PracticeClock::utc('2027-01-18 14:45')]);

    foreach ([$seen, []] as $what) {
        $this->put(route('practice.appointments.update', $appointment), ['date' => '2027-01-11', 'time' => '09:00', ...$what])
            ->assertRedirect(route('practice.appointments.show', $appointment))
            ->assertInertiaFlash('toast.type', 'error');
        $this->put(route('practice.appointments.status.update', $appointment), ['status' => 'cancelled', ...$what])
            ->assertRedirect(route('practice.appointments.show', $appointment))
            ->assertInertiaFlash('toast.type', 'error');
    }

    expect($appointment->refresh())->status->toBe(AppointmentStatus::Booked)->starts_at->toEqual(PracticeClock::utc('2027-01-18 14:00'));
    Mail::assertNothingQueued();
});

test('only one that is booked can be moved', function () {
    $appointment = appointmentAt('2027-01-11 09:00', ['status' => AppointmentStatus::Cancelled]);

    $this->get(route('practice.appointments.edit', $appointment))->assertRedirect(route('practice.appointments.show', $appointment));
    putAsSeen('update', $appointment, ['date' => '2027-01-12', 'time' => '09:00'])->assertConflict();
});

/** @return array<string, string|null> what staff type during a call */
function call(array $changes = []): array
{
    return [
        'service_id' => test()->service->id, 'date' => '2027-01-04', 'time' => '20:05', 'name' => 'Example Caller', 'phone' => '560 1234',
        'email' => '', 'locale' => 'pap', 'date_of_birth' => '', 'guardian_name' => '', 'guardian_phone' => '', ...$changes,
    ];
}

test('staff make an appointment by phone, tonight and without an email address', function () {
    $this->post(route('practice.appointments.store'), call())->assertRedirect(route('practice.appointments.show', Appointment::sole()));

    expect(Appointment::sole())
        ->starts_at->toEqual(PracticeClock::utc('2027-01-04 20:05'))
        ->name->toBe('Example Caller')->email->toBeNull()->date_of_birth->toBeNull()
        ->price->toBe('120.00')->status->toBe(AppointmentStatus::Booked);
    Mail::assertNotQueued(AppointmentMail::class);
});

test('with an email address the confirmation goes out, in their language', function () {
    $this->post(route('practice.appointments.store'), call(['email' => 'caller@example.com']));

    Mail::assertQueued(fn (AppointmentMail $mail) => $mail->locale === 'pap');
});

test('a mistake in the call is refused', function (array $change, string $field) {
    appointmentAt('2027-01-11 09:00');

    $this->post(route('practice.appointments.store'), call($change))->assertSessionHasErrors($field);

    expect(Appointment::count())->toBe(1);
})->with([
    'another appointment is in the way' => [['date' => '2027-01-11', 'time' => '09:30'], 'time'],
    'no phone number' => [['phone' => ''], 'phone'],
    'half an email address' => [['email' => 'caller@'], 'email'],
    'born tomorrow' => [['date_of_birth' => '2027-01-05'], 'date_of_birth'],
    'a language we do not have' => [['locale' => 'fr'], 'locale'],
    'a service that is gone' => [['service_id' => '01a2a09f-fea7-74d4-be00-000000000000'], 'service_id'],
    'a patient whose id is no id' => [['patient_id' => 'x', 'episode_id' => '01a2a09f-fea7-74d4-be00-000000000000'], 'patient_id'],
]);

test('the next visit is a week later at the same time, for the same person', function () {
    $this->get(route('practice.appointments.create'))->assertOk()->assertInertia(fn (Assert $page) => $page->where('proposal', null)->has('services', 1));

    $appointment = appointmentAt('2027-01-04 09:00', ['name' => 'Example Person', 'phone' => '560 1234', 'date_of_birth' => '1990-05-14', 'locale' => 'nl']);

    $this->get(route('practice.appointments.create', ['from' => $appointment->id]))->assertInertia(fn (Assert $page) => $page->where('proposal', [
        'patient_id' => null, 'episode_id' => null, 'service_id' => $this->service->id, 'date' => '2027-01-11', 'time' => '09:00',
        'name' => 'Example Person', 'phone' => '560 1234', 'email' => 'booker@example.com', 'locale' => 'nl', 'date_of_birth' => '1990-05-14',
        'guardian_name' => null, 'guardian_phone' => null,
    ]));
});

test('the next visit after one of long ago is on a day that is still to come', function (string $before, string $next) {
    $appointment = appointmentAt($before);

    $this->get(route('practice.appointments.create', ['from' => $appointment->id]))
        ->assertInertia(fn (Assert $page) => $page->where('proposal.date', $next)->where('proposal.time', PracticeClock::local($appointment->starts_at)->format('H:i')));
})->with([
    'two months' => ['2026-11-05 09:00', '2027-01-07'],
    'today, but later' => ['2026-12-28 09:00', '2027-01-04'],
    'today, but over' => ['2026-12-28 07:00', '2027-01-11'],
]);

test('an appointment is with whoever staff choose, and the next visit stays with them', function () {
    $colleague = User::factory()->create();

    $this->get(route('practice.appointments.create'))->assertInertia(fn (Assert $page) => $page->has('practitioners', 2)->where('practitioner', auth()->id()));
    $this->post(route('practice.appointments.store'), call(['practitioner' => $colleague->id]))->assertSessionHasNoErrors();
    $this->post(route('practice.appointments.store'), call(['practitioner' => 0]))->assertSessionHasErrors('practitioner');

    expect(($appointment = Appointment::sole())->practitioner_id)->toBe($colleague->id);
    $this->get(route('practice.appointments.create', ['from' => $appointment->id]))->assertInertia(fn (Assert $page) => $page->where('practitioner', $colleague->id));
});

test('a colleague takes an appointment over, if they have the time', function () {
    $colleague = User::factory()->create();
    $appointment = appointmentAt('2027-01-11 09:00');
    $same = ['date' => '2027-01-11', 'time' => '09:00'];
    $other = Appointment::factory()->for($colleague, 'practitioner')->at('2027-01-11 09:15')->create();

    putAsSeen('update', $appointment, [...$same, 'practitioner' => $colleague->id])->assertSessionHasErrors('time');
    $other->delete();
    putAsSeen('update', $appointment, [...$same, 'practitioner' => $colleague->id])->assertSessionHasNoErrors();
    // Moved by someone else, it stays with whoever has it.
    putAsSeen('update', $appointment, [...$same, 'time' => '10:00'])->assertSessionHasNoErrors();

    expect($appointment->refresh())->practitioner_id->toBe($colleague->id)->starts_at->toEqual(PracticeClock::utc('2027-01-11 10:00'));
});
