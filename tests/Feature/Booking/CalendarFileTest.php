<?php

use App\Actions\Scheduling\MoveAppointment;
use App\Enums\Scheduling\AppointmentStatus;
use App\Models\Content\Text;
use App\Models\Scheduling\Appointment;
use App\Support\AppointmentLink;
use App\Support\PracticeClock;

beforeEach(function () {
    $this->travelTo(PracticeClock::utc('2027-01-04 08:00'));

    Text::create(['key' => 'contact.address', 'value' => ['en' => "Example Street 1, upstairs; left\nOranjestad"]]);
    $this->appointment = Appointment::factory()->at('2027-01-11 09:00')->create(['name' => 'Example Person']);
});

test('the page offers a file for the calendar, with the time, the practice and the address', function () {
    $address = AppointmentLink::to('calendar', $this->appointment, 'en');
    $this->get(AppointmentLink::to('show', $this->appointment, 'en'))->assertSee($address);

    $file = $this->get($address)->assertOk()->assertHeader('Content-Type', 'text/calendar; charset=utf-8')->content();

    expect(explode("\r\n", $file))->toContain(
        'BEGIN:VCALENDAR',
        "UID:{$this->appointment->id}",
        'SEQUENCE:0',
        // Nine in the morning on Aruba.
        'DTSTART:20270111T130000Z',
        'SUMMARY:MetaFysio',
        'LOCATION:Example Street 1\, upstairs\; left\nOranjestad',
        'END:VCALENDAR',
    )->and($file)->toEndWith("END:VCALENDAR\r\n")->not->toContain('Example Person')->not->toContain((string) $this->appointment->service->name);
});

test('after a move the file replaces the one from before', function () {
    $this->travel(1)->hours();
    app(MoveAppointment::class)->handle($this->appointment, PracticeClock::utc('2027-01-12 14:00'));

    $this->get(AppointmentLink::to('calendar', $this->appointment, 'en'))
        ->assertSee("UID:{$this->appointment->id}")->assertSee('SEQUENCE:3600')->assertSee('DTSTART:20270112T180000Z');
});

test('there is none for a cancelled appointment, or without the signature', function () {
    $this->get("/en/appointments/{$this->appointment->id}/calendar")->assertForbidden();

    $this->appointment->update(['status' => AppointmentStatus::Cancelled]);
    $this->get(AppointmentLink::to('calendar', $this->appointment, 'en'))->assertNotFound();
});
