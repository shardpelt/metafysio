<?php

use App\Actions\Records\RemovePatient;
use App\Models\Patients\Patient;
use App\Models\Records\Erasure;
use App\Models\Scheduling\Appointment;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->travelTo('2027-01-04 12:00');
    $this->actingAsStaff();
});

/** @return list<string> the names that are found */
function searched(string $words): array
{
    return test()->postJson(route('practice.patients.search'), ['words' => $words])->assertOk()->json('*.name');
}

test('a patient can be added, opened and changed', function () {
    $details = ['name' => 'Example Person', 'date_of_birth' => '1990-05-14', 'locale' => 'nl', 'phone' => '560 1234'];

    $this->post(route('practice.patients.store'), [...$details, 'date_of_birth' => ''])->assertSessionHasErrors('date_of_birth');
    $this->post(route('practice.patients.store'), $details)->assertSessionHasNoErrors();
    $patient = Patient::sole();

    $this->get(route('practice.patients.show', $patient))->assertInertia(fn (Assert $page) => $page
        ->where('patient.name', 'Example Person')->where('patient.born', '14 May 1990')->where('patient.age', 36));

    $this->put(route('practice.patients.update', $patient), [...$details, 'phone' => ''])->assertSessionHasNoErrors();
    expect($patient->refresh()->phone)->toBeNull();
});

test('someone is a year older on their birthday on Aruba, not when it starts elsewhere', function () {
    $patient = Patient::factory()->create(['date_of_birth' => '2000-01-05']);
    $age = fn () => $this->get(route('practice.patients.show', $patient))->inertiaProps('patient.age');

    $this->travelTo('2027-01-05 03:59');
    expect($age())->toBe(26);
    $this->travelTo('2027-01-05 04:00');
    expect($age())->toBe(27);
});

test('a patient is found by parts of the name in any order, without accents, and by phone', function () {
    Patient::factory()->create(['name' => 'José Example', 'phone' => '+297 560 1234']);
    Patient::factory()->create(['name' => 'Joan Other', 'phone' => null]);

    expect(searched('jo'))->toBe(['Joan Other', 'José Example'])
        ->and(searched('exam jose'))->toBe(['José Example'])
        ->and(searched('5601234'))->toBe(['José Example'])
        ->and(searched('560-12 34'))->toBe(['José Example'])
        ->and(searched('%'))->toBe([])
        ->and(searched('jose other'))->toBe([]);
});

test('what someone looks for is never in an address', function () {
    $this->get(route('practice.patients.index').'/search?words=jose')->assertNotFound();
});

test('the page of a patient has every visit, the latest first', function () {
    $patient = Patient::factory()->create();
    Appointment::factory()->for($patient)->at('2026-12-01 09:00')->create();
    Appointment::factory()->for($patient)->at('2027-01-11 09:00')->create();
    Appointment::factory()->at('2027-01-12 09:00')->create();

    $this->get(route('practice.patients.show', $patient))->assertInertia(fn (Assert $page) => $page
        ->has('appointments', 2)
        ->where('appointments.0.moment', '11 January 2027, 9:00 AM')->where('appointments.0.ahead', true)
        ->where('appointments.1.ahead', false));
});

test('an appointment is linked to a patient who was here before, and nothing else about it changes', function () {
    $patient = Patient::factory()->create();
    $appointment = Appointment::factory()->create();
    $changed = $appointment->refresh()->updated_at;
    $this->travel(5)->minutes();

    $this->put(route('practice.appointments.patient.update', $appointment), ['patient' => $patient->id])
        ->assertRedirect(route('practice.patients.show', $patient));

    // The reminder goes by when the appointment last changed.
    expect($appointment->refresh())->patient_id->toBe($patient->id)->updated_at->toEqual($changed)->name->not->toBe($patient->name);
    $this->get(route('practice.appointments.show', $appointment))->assertInertia(fn (Assert $page) => $page->where('patient.id', $patient->id));
});

test('someone new is added from their appointment, with what they typed filled in', function () {
    $appointment = Appointment::factory()->create(['name' => 'New Person', 'date_of_birth' => '1980-02-01']);

    $this->get(route('practice.patients.create', ['appointment' => $appointment->id]))->assertInertia(fn (Assert $page) => $page
        ->where('person.name', 'New Person')->where('person.date_of_birth', '1980-02-01')->where('appointment', $appointment->id));
    $this->post(route('practice.patients.store'), ['name' => 'New Person', 'date_of_birth' => '1981-02-01', 'locale' => 'en', 'appointment' => $appointment->id])
        ->assertSessionHasNoErrors();

    expect($appointment->refresh()->patient)->date_of_birth->toEqual(CarbonImmutable::parse('1981-02-01'));
});

test('patients who look like the booker are suggested, the most alike first, and what is the same is said', function () {
    $appointment = Appointment::factory()->create(['name' => 'Jose Example', 'date_of_birth' => '1980-02-01', 'phone' => '560 1234', 'email' => 'home@example.com']);
    $family = Patient::factory()->create(['email' => 'Home@example.com']);
    $same = Patient::factory()->create(['name' => 'José Example', 'date_of_birth' => '1980-02-01', 'phone' => '+297 560-1234']);
    $namesake = Patient::factory()->create(['name' => 'Jose Example', 'date_of_birth' => '1950-02-01']);
    Patient::factory()->create();

    $this->get(route('practice.appointments.patient.edit', $appointment))->assertInertia(fn (Assert $page) => $page
        ->has('likely', 3)
        ->where('likely.0.id', $same->id)->where('likely.0.same', ['name', 'date of birth', 'phone'])
        ->where('likely.1.id', $namesake->id)->where('likely.1.same', ['name'])
        ->where('likely.2.id', $family->id)->where('likely.2.same', ['email']));
});

test('an appointment without a phone or email is like nobody for that', function () {
    Patient::factory()->create(['phone' => null, 'email' => null]);
    $appointment = Appointment::factory()->create(['phone' => null, 'email' => null, 'date_of_birth' => null]);

    $this->get(route('practice.appointments.patient.edit', $appointment))->assertInertia(fn (Assert $page) => $page->has('likely', 0));
});

test('a new appointment for a patient, and their next visit, start from what is known now', function () {
    $patient = Patient::factory()->create(['phone' => '560 9999']);
    $appointment = Appointment::factory()->for($patient)->create(['phone' => '560 1111']);

    foreach (['patient' => $patient->id, 'from' => $appointment->id] as $name => $id) {
        $this->get(route('practice.appointments.create', [$name => $id]))->assertInertia(fn (Assert $page) => $page
            ->where('proposal.patient_id', $patient->id)->where('proposal.phone', '560 9999'));
    }

    $this->post(route('practice.appointments.store'), [
        'service_id' => $appointment->service_id, 'date' => '2027-01-20', 'time' => '09:00', 'name' => $patient->name,
        'phone' => '560 9999', 'locale' => 'en', 'patient_id' => $patient->id, 'practitioner' => auth()->id(),
    ])->assertSessionHasNoErrors();
    expect($patient->appointments()->count())->toBe(2);
});

test('only a patient without appointments can be removed', function () {
    [$mistake, $treated] = Patient::factory()->count(2)->create();
    Appointment::factory()->for($treated)->create();

    $this->delete(route('practice.patients.destroy', $mistake))->assertRedirect(route('practice.patients.index'));
    $this->delete(route('practice.patients.destroy', $treated))->assertConflict();

    expect(Patient::query()->pluck('id')->all())->toBe([$treated->id]);

    // Linked right after the check: the database refuses, and who stays may not be on the list of erasures.
    expect(fn () => app(RemovePatient::class)->handle($treated, auth()->user()))->toThrow(QueryException::class)
        ->and(Erasure::sole()->patient_id)->toBe($mistake->id);
});
