<?php

use App\Actions\Records\EraseDossier;
use App\Actions\Scheduling\CancelAppointment;
use App\Enums\Scheduling\AppointmentChange;
use App\Enums\Scheduling\AppointmentStatus;
use App\Mail\AppointmentMail;
use App\Models\Contact\Message;
use App\Models\Dossier\Episode;
use App\Models\Intake\Intake;
use App\Models\Patients\Patient;
use App\Models\Records\Erasure;
use App\Models\Scheduling\Appointment;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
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

test('nothing is erased while the email that a visit is off still waits', function () {
    config(['queue.default' => 'database', 'queue.connections.database.table' => 'waiting']);
    DB::statement('create table waiting (id bigserial, queue text, payload text, attempts int, reserved_at int, available_at int, created_at int)');
    $coming = Appointment::factory()->for($this->patient)->at('2027-01-12 09:00')->create(['email' => 'ana@example.com']);

    app(CancelAppointment::class)->handle($coming);

    $this->get(route('practice.patients.erasure.create', $this->patient))->assertInertia(fn (Assert $page) => $page
        ->has('coming', 1)->where('coming.0.id', $coming->id)->where('coming.0.status', 'cancelled')->has('toCall', 0));
    ($this->erase)()->assertConflict();

    $this->artisan('queue:work', ['--stop-when-empty' => true]);

    expect(Mail::mailer()->getSymfonyTransport()->messages()->map(fn ($sent) => $sent->getOriginalMessage()->getTo()[0]->getAddress()))->toContain('ana@example.com');
    ($this->erase)()->assertRedirect(route('practice.patients.index'));
    expect(Patient::query()->exists())->toBeFalse();
});

test('when the email that a visit is off never arrives, the page says to call first', function () {
    Mail::fake();
    $coming = Appointment::factory()->for($this->patient)->at('2027-01-12 09:00')->create(['email' => 'ana@example.com']);
    app(CancelAppointment::class)->handle($coming);

    // An older one, about booking it, says nothing about this one.
    new AppointmentMail($coming->fresh(), AppointmentChange::Booked)->failed();
    ($this->erase)()->assertConflict();

    new AppointmentMail($coming->fresh(), AppointmentChange::Cancelled)->failed();

    $this->get(route('practice.patients.erasure.create', $this->patient))->assertInertia(fn (Assert $page) => $page
        ->has('coming', 0)->has('toCall', 1)->where('toCall.0.id', $coming->id));
    ($this->erase)()->assertRedirect(route('practice.patients.index'));
});

test('a cancelled visit that nobody gets an email about stops nothing', function (array $visit) {
    Mail::fake();
    app(CancelAppointment::class)->handle(Appointment::factory()->for($this->patient)->create($visit));

    ($this->erase)()->assertRedirect(route('practice.patients.index'));
})->with([
    'no address' => [['email' => null]],
    'already past' => [fn () => ['starts_at' => now()->subHour(), 'ends_at' => now()]],
]);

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

test('what a restored backup brings back is erased again, also a visit that was not linked yet then', function () {
    $rows = fn (string $table) => DB::table($table)->get()->map(fn ($row) => (array) $row)->all();
    $backup = array_map($rows, ['patients' => 'patients', 'episodes' => 'episodes', 'appointments' => 'appointments', 'intakes' => 'intakes']);
    ($this->erase)();

    $backup['appointments'][0]['patient_id'] = $backup['appointments'][0]['episode_id'] = null;
    foreach ($backup as $table => $lines) {
        DB::table($table)->insert($lines);
    }
    // In the backup this one was still linked to them.
    Appointment::factory()->for($this->patient)->create();

    $this->artisan('erasures:apply')->expectsOutput('Erasures in the list: 1. Removed again: 1.')->assertSuccessful();
    expect(wholeDatabase())->not->toContain('Ana Example')->and(Appointment::count())->toBe(0);
    $this->artisan('erasures:apply')->expectsOutput('Erasures in the list: 1. Removed again: 0.');
});

test('a second record of someone, removed after the backup, is removed again too', function () {
    $second = Patient::factory()->create(['name' => 'Anna Exampel']);
    $episode = Episode::factory()->for($second)->create();
    $backup = [DB::table('patients')->find($second->id), DB::table('episodes')->find($episode->id)];

    $this->delete(route('practice.episodes.destroy', $episode))->assertRedirect();
    $this->delete(route('practice.patients.destroy', $second))->assertRedirect();
    ($this->erase)();
    DB::table('patients')->insert((array) $backup[0]);
    DB::table('episodes')->insert((array) $backup[1]);

    $this->artisan('erasures:apply')->expectsOutput('Erasures in the list: 2. Removed again: 1.')->assertSuccessful();
    expect(wholeDatabase())->not->toContain('Anna Exampel')->and(Episode::query()->exists())->toBeFalse();
});

test('whoever adds a patient for a visit that is erased at that moment hears that it is gone', function () {
    $details = ['name' => 'New Example', 'date_of_birth' => '1980-02-01', 'locale' => 'en', 'appointment' => $this->visit->id];

    // Right after the form was checked, and before the visit is looked up.
    $erased = false;
    DB::listen(function (QueryExecuted $query) use (&$erased) {
        if (! $erased && str_starts_with($query->sql, 'select count(*)') && str_contains($query->sql, '"appointments"')) {
            $erased = true;
            app(EraseDossier::class)->handle($this->patient, auth()->user());
        }
    });

    $this->post(route('practice.patients.store'), $details)->assertNotFound();
    expect($erased)->toBeTrue()->and(Patient::query()->exists())->toBeFalse();
});

test('the list of erasures fits in an older database, also what someone erased who had no login yet then', function () {
    $erasure = Erasure::create(['patient_id' => $this->patient->id, 'appointment_ids' => [], 'user_id' => auth()->id() + 1]);

    $this->artisan('erasures:apply')->expectsOutput('Erasures in the list: 1. Removed again: 1.');
    expect(Patient::query()->whereKey($erasure->patient_id)->exists())->toBeFalse();
});
