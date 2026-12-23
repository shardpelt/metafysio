<?php

use App\Enums\Scheduling\AppointmentStatus;
use App\Enums\StaffRole;
use App\Models\Contact\Message;
use App\Models\Dossier\Episode;
use App\Models\Intake\Intake;
use App\Models\Patients\Patient;
use App\Models\Records\Erasure;
use App\Models\Scheduling\Appointment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->travelTo('2027-01-11 12:00');
    $this->actingAsStaff();
    $this->patient = Patient::factory()->create(['name' => 'Ana Example', 'email' => 'ana@example.com', 'date_of_birth' => '1990-05-14']);
    $episode = Episode::factory()->for($this->patient)->create(['diagnosis' => 'Capsulitis']);
    $this->visit = Appointment::factory()->for($this->patient)->for($episode)->at('2027-01-08 09:00')
        ->create(['name' => 'Ana Example', 'email' => 'ana@example.com', 'status' => AppointmentStatus::Attended]);
    Intake::create(['appointment_id' => $this->visit->id, 'name' => 'Shockwave', 'answers' => [['question' => 'Since when?', 'answer' => 'May']]]);
    $this->erase = fn (string $name = 'Ana Example') => $this->post(route('practice.patients.erasure.store', $this->patient), ['name' => $name]);
});

/** Every row of every table, as text. */
function wholeDatabase(): string
{
    return collect(Schema::getTableListing(schemaQualified: false))->map(fn (string $table) => DB::table($table)->get()->toJson())->implode("\n");
}

test('an erased dossier is nowhere any more, and the rest stays', function () {
    $other = Appointment::factory()->for(Patient::factory()->create(['name' => 'Ben Example']))->create();
    expect(wholeDatabase())->toContain('Ana Example')->toContain('ana@example.com');

    ($this->erase)()->assertRedirect(route('practice.patients.index'));

    expect(wholeDatabase())->not->toContain('Ana Example')->not->toContain('ana@example.com')->not->toContain('1990-05-14')->toContain('Ben Example')
        ->and(Intake::query()->exists())->toBeFalse()
        ->and(Episode::query()->exists())->toBeFalse()
        ->and(Appointment::sole()->is($other))->toBeTrue()
        ->and(Erasure::sole())->patient_id->toBe($this->patient->id)->appointment_ids->toBe([$this->visit->id])->user_id->toBe(auth()->id());
});

test('nothing is erased by a slip, or while a visit is coming', function () {
    ($this->erase)('ana')->assertSessionHasErrors('name');

    $coming = Appointment::factory()->for($this->patient)->at('2027-01-12 09:00')->create();
    $this->get(route('practice.patients.erasure.create', $this->patient))->assertInertia(fn (Assert $page) => $page->has('coming', 1)->where('coming.0.id', $coming->id));
    ($this->erase)()->assertConflict();

    expect(Patient::query()->count())->toBe(1);
});

test('appointments that may also be theirs are shown first', function () {
    $sameEmail = Appointment::factory()->at('2027-01-04 09:00')->create(['email' => 'ANA@example.com']);
    $sameName = Appointment::factory()->at('2027-01-05 09:00')->create(['name' => 'Aná example', 'date_of_birth' => '1990-05-14']);
    Appointment::factory()->at('2027-01-06 09:00')->create(['name' => 'Ana Example', 'date_of_birth' => '1960-01-01']);

    $this->get(route('practice.patients.erasure.create', $this->patient))->assertInertia(fn (Assert $page) => $page
        ->has('unlinked', 2)->where('unlinked', fn ($lines) => $lines->pluck('id')->sort()->values()->all() === collect([$sameEmail->id, $sameName->id])->sort()->values()->all()));
});

test('messages that may be theirs are counted, because they stay', function () {
    $this->patient->update(['phone' => '+2975601234']);
    foreach (['Ana@example.com', '+2975601234', 'ben@example.com'] as $replyTo) {
        Message::factory()->create(['reply_to' => $replyTo]);
    }

    $this->get(route('practice.patients.erasure.create', $this->patient))->assertInertia(fn (Assert $page) => $page->where('messages', 2));
});

test('only the main practitioner erases', function (StaffRole $role) {
    $this->actingAsStaff($role);

    $this->get(route('practice.patients.erasure.create', $this->patient))->assertForbidden();
    ($this->erase)()->assertForbidden();
})->with([StaffRole::Practitioner, StaffRole::Owner]);

test('what a restored backup brings back is erased again, also a visit that was not linked yet then', function () {
    $rows = fn (string $table) => DB::table($table)->get()->map(fn ($row) => (array) $row)->all();
    $backup = array_map($rows, ['patients' => 'patients', 'episodes' => 'episodes', 'appointments' => 'appointments', 'intakes' => 'intakes']);
    ($this->erase)();

    $backup['appointments'][0]['patient_id'] = $backup['appointments'][0]['episode_id'] = null;
    foreach ($backup as $table => $lines) {
        DB::table($table)->insert($lines);
    }

    $this->artisan('erasures:apply')->expectsOutput('Erasures in the list: 1. Removed again: 1.')->assertSuccessful();
    expect(wholeDatabase())->not->toContain('Ana Example');
    $this->artisan('erasures:apply')->expectsOutput('Erasures in the list: 1. Removed again: 0.');
});
