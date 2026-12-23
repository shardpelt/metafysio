<?php

use App\Actions\Scheduling\MoveAppointment;
use App\Mail\AppointmentReminder;
use App\Models\Scheduling\Appointment;
use App\Models\Scheduling\Service;
use App\Support\PracticeClock;
use Illuminate\Support\Facades\Mail;

// It is Monday 4 January 2027, seven in the morning on Aruba, when these appointments are made.
beforeEach(function () {
    $this->travelTo(PracticeClock::utc('2027-01-04 07:00'));
    $this->service = Service::factory()->create(['name' => ['en' => 'Shockwave therapy']]);
});

/** An hour in the life of the scheduler. */
function hourAt(string $localTime): void
{
    test()->travelTo(PracticeClock::utc($localTime));
    test()->artisan('schedule:run')->assertSuccessful();
}

function reminded(string $at, array $details = []): Appointment
{
    return Appointment::factory()->for(test()->service)->at($at)->create(['email' => 'booker@example.com', 'locale' => 'nl', ...$details]);
}

test('the day before, the booker gets one reminder in their language, with time left to cancel', function () {
    $appointment = reminded('2027-01-11 09:00');
    Mail::fake();

    hourAt('2027-01-10 06:00');
    Mail::assertNothingQueued();

    hourAt('2027-01-10 07:00');
    hourAt('2027-01-10 08:00');
    Mail::assertQueuedCount(1);
    Mail::assertQueued(fn (AppointmentReminder $mail) => $mail->locale === 'nl' && $mail->appointment->is($appointment));
    expect($appointment->isChangeable())->toBeTrue();
});

test('the reminder says when and where to change it, but not for what', function () {
    $this->travelTo(PracticeClock::utc('2027-01-10 07:00'));

    $mail = new AppointmentReminder(reminded('2027-01-11 09:00', ['name' => 'Example Person']))->locale('en');

    $mail->assertHasSubject('Reminder of your appointment');
    $mail->assertSeeInText('Monday 11 January, 9:00 AM');
    $mail->assertSeeInText('until Sunday 10 January, 9:00 AM');
    $mail->assertDontSeeInHtml('Shockwave');
    $mail->assertDontSeeInHtml('Example Person');
});

test('nobody is reminded of an appointment that is cancelled, over, without an email address, or just made', function () {
    $this->travelTo(PracticeClock::utc('2027-01-01 08:00'));
    reminded('2027-01-11 09:00')->update(['status' => 'cancelled']);
    reminded('2027-01-11 10:00', ['email' => null]);
    reminded('2027-01-10 06:00');
    $this->travelTo(PracticeClock::utc('2027-01-09 12:00'));
    reminded('2027-01-11 11:00');
    Mail::fake();

    foreach (['2027-01-10 07:00', '2027-01-10 09:00', '2027-01-10 20:00', '2027-01-11 08:00'] as $hour) {
        hourAt($hour);
    }

    Mail::assertNothingQueued();
});

test('one that was moved after its reminder gets a new one', function () {
    $appointment = reminded('2027-01-11 09:00');
    Mail::fake();
    hourAt('2027-01-10 08:00');

    $this->travelTo(PracticeClock::utc('2027-01-10 08:30'));
    app(MoveAppointment::class)->handle($appointment->refresh(), PracticeClock::utc('2027-01-18 09:00'));

    hourAt('2027-01-10 10:00');
    Mail::assertQueued(AppointmentReminder::class, 1);
    hourAt('2027-01-17 08:00');
    Mail::assertQueued(AppointmentReminder::class, 2);
});
