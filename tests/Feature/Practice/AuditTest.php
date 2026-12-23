<?php

use App\Enums\Records\AuditAction;
use App\Enums\StaffRole;
use App\Models\Contact\Message;
use App\Models\Intake\Intake;
use App\Models\Patients\Patient;
use App\Models\Records\AuditLine;
use App\Models\Scheduling\Appointment;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Passkeys\Events\PasskeyDeleted;
use Laravel\Passkeys\Events\PasskeyRegistered;
use Laravel\Passkeys\Passkey;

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

    [$made, $changed] = AuditLine::query()->where('subject_type', 'appointments')->orderBy('id')->get();

    expect($made->action)->toBe(AuditAction::Made)
        ->and($changed->action)->toBe(AuditAction::Changed)
        ->and($changed->user_id)->toBe(auth()->id())
        ->and($changed->subject_id)->toBe($appointment->id)
        ->and($changed->fields)->toBe(['name', 'phone'])
        ->and(AuditLine::query()->get()->toJson())->not->toContain('Made Up', 'Somebody Else', '1111');
});

test('a change of a login is in the log too: a role, a password, a passkey', function () {
    $this->actingAsStaff();
    $colleague = User::factory()->create(['role' => StaffRole::Practitioner]);

    $this->put(route('practice.staff.update', $colleague), ['name' => $colleague->name, 'email' => $colleague->email, 'role' => 'lead', 'is_active' => 'on']);
    $this->put(route('user-password.update'), ['current_password' => 'password', 'password' => 'another password', 'password_confirmation' => 'another password']);
    PasskeyRegistered::dispatch(auth()->user(), new Passkey);
    PasskeyDeleted::dispatch(auth()->user(), new Passkey);

    expect(AuditLine::query()->where('action', AuditAction::Changed)->orderBy('id')->get()->map->only(['user_id', 'subject_type', 'subject_id', 'fields'])->all())->toBe([
        ['user_id' => auth()->id(), 'subject_type' => 'users', 'subject_id' => (string) $colleague->id, 'fields' => ['role']],
        ['user_id' => auth()->id(), 'subject_type' => 'users', 'subject_id' => (string) auth()->id(), 'fields' => ['password']],
        ['user_id' => auth()->id(), 'subject_type' => 'users', 'subject_id' => (string) auth()->id(), 'fields' => ['passkeys']],
        ['user_id' => auth()->id(), 'subject_type' => 'users', 'subject_id' => (string) auth()->id(), 'fields' => ['passkeys']],
    ]);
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
        // The logins of the practitioner and of who looks, two appointments, three pages.
        ->has('lines.data', 7)
        ->where('lines.data.0.address', "/practice/appointments/{$other->id}")
        ->where('lines.data.0.who', auth()->user()->name)
        ->where('lines.data.6.who', null));

    Intake::create(['appointment_id' => $one->id, 'name' => 'Shockwave', 'answers' => []]);
    $this->get(route('practice.audit.index', ['appointment' => $one->id]))->assertInertia(fn (Assert $page) => $page
        ->has('lines.data', 4)
        ->where('lines.data.0.subject_type', 'intakes')
        ->where('lines.data.1.address', "/practice/appointments/create?from={$one->id}")
        ->where('lines.data.3.action', 'made'));
});

test('older lines about one patient are about that patient too', function () {
    $this->actingAsStaff();
    $patient = Patient::factory()->create();
    foreach (range(1, 50) as $time) {
        $patient->audit(AuditAction::Changed, ['phone']);
    }

    $this->get(route('practice.audit.index', ['patient' => $patient->id]))
        ->assertInertia(fn (Assert $page) => $page->where('lines.next_page_url', fn (string $address) => str_contains($address, "patient={$patient->id}")));
});
