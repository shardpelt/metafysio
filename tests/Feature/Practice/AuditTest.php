<?php

use App\Enums\Records\AuditAction;
use App\Enums\StaffRole;
use App\Models\Contact\Message;
use App\Models\Records\AuditLine;
use App\Models\Scheduling\Appointment;
use Inertia\Testing\AssertableInertia as Assert;

test('opening a page about people leaves a line that says who opened what', function () {
    $appointment = Appointment::factory()->create();
    $this->actingAsStaff(StaffRole::Practitioner);

    $this->get(route('practice.appointments.show', $appointment))->assertOk();
    $this->get(route('practice.calendar', ['view' => 'day', 'date' => '2027-01-11']))->assertOk();
    $this->get(route('practice.today'))->assertOk();

    expect(AuditLine::query()->where('action', AuditAction::Opened)->where('user_id', auth()->id())->orderBy('id')->pluck('address')->all())->toBe([
        "/practice/appointments/{$appointment->id}",
        '/practice/calendar?view=day&date=2027-01-11',
        '/practice',
    ]);
});

test('a page that was refused or is not there leaves no line', function () {
    $appointment = Appointment::factory()->create();
    $this->actingAsStaff(StaffRole::Owner);

    $this->get(route('practice.appointments.show', $appointment))->assertForbidden();
    $this->get(route('practice.today'))->assertRedirect();

    expect(AuditLine::query()->where('action', AuditAction::Opened)->exists())->toBeFalse();
});

test('a change leaves the names of the fields, not what is in them', function () {
    $this->actingAsStaff();
    $appointment = Appointment::factory()->create(['name' => 'Made Up']);
    $appointment->update(['name' => 'Somebody Else', 'phone' => '+297 000 1111']);

    [$made, $changed] = AuditLine::query()->orderBy('id')->get();

    expect($made->action)->toBe(AuditAction::Made)
        ->and($changed->action)->toBe(AuditAction::Changed)
        ->and($changed->user_id)->toBe(auth()->id())
        ->and($changed->subject_id)->toBe($appointment->id)
        ->and($changed->fields)->toBe(['name', 'phone'])
        ->and(AuditLine::query()->get()->toJson())->not->toContain('Made Up', 'Somebody Else', '1111');
});

test('the line about a removed message stays', function () {
    $message = Message::factory()->create();
    $this->actingAsStaff()->delete(route('practice.messages.destroy', $message));

    expect(AuditLine::query()->listed()->first())
        ->action->toBe(AuditAction::Removed)
        ->subject_id->toBe($message->id);
});

test('the main practitioner reads the log, of everything or of one appointment', function () {
    [$one, $other] = Appointment::factory()->count(2)->sequence(['starts_at' => '2027-01-11 14:00', 'ends_at' => '2027-01-11 14:45'], ['starts_at' => '2027-01-12 14:00', 'ends_at' => '2027-01-12 14:45'])->create();
    $this->actingAsStaff();
    $this->get(route('practice.appointments.show', $one));
    $this->get(route('practice.appointments.create', ['from' => $one->id]));
    $this->get(route('practice.appointments.show', $other));

    $this->get(route('practice.audit.index'))->assertInertia(fn (Assert $page) => $page
        ->has('lines.data', 5)
        ->where('lines.data.0.address', "/practice/appointments/{$other->id}")
        ->where('lines.data.0.who', auth()->user()->name)
        ->where('lines.data.4.who', null));

    $this->get(route('practice.audit.index', ['appointment' => $one->id]))->assertInertia(fn (Assert $page) => $page
        ->has('lines.data', 3)
        ->where('lines.data.0.address', "/practice/appointments/create?from={$one->id}")
        ->where('lines.data.2.action', 'made'));
});

test('nobody else reads the log', function (StaffRole $role) {
    $this->actingAsStaff($role)->get(route('practice.audit.index'))->assertForbidden();
})->with([[StaffRole::Practitioner], [StaffRole::Owner]]);
