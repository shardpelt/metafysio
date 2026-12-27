<?php

use App\Actions\Records\ApplyErasure;
use App\Models\Contact\Message;
use App\Models\Dossier\Episode;
use App\Models\Intake\Intake;
use App\Models\Patients\Patient;
use App\Models\Records\Erasure;
use App\Models\Scheduling\Appointment;
use App\Models\Scheduling\Service;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

/*
 * A restored backup brings back who was erased since, and erasures:apply removes them again (docs/recipes.md). What went
 * wrong with that, time after time, was something that staff did in between. A new case is a line in one of the two lists.
 */

beforeEach(function () {
    $this->travelTo('2027-01-11 12:00');
    $this->actingAsStaff();
    $service = Service::factory()->create();

    /** A visit that was attended, in an episode and with a questionnaire. */
    $day = 0;
    $this->visit = function (?Patient $patient) use ($service, &$day): Appointment {
        $visit = Appointment::factory()->for($service)->at(sprintf('2027-01-%02d 09:00', ++$day))
            ->create(['patient_id' => $patient?->id, 'episode_id' => $patient?->episodes()->value('id')]);
        Intake::create(['appointment_id' => $visit->id, 'name' => 'Shockwave', 'answers' => [['question' => 'Since when?', 'answer' => 'May']]]);

        return $visit;
    };

    // Ana and Ben are both in it twice. Zoe never came.
    $this->patients = collect(['ana', 'ana again', 'ben', 'ben again', 'zoe'])
        ->mapWithKeys(fn (string $who) => [$who => Patient::factory()->has(Episode::factory())->create(['name' => $who])]);
    ($this->visit)($this->patients['ana']);
    ($this->visit)($this->patients['ben']);
});

/** Everything the app has about people, by id. */
function people(): array
{
    return collect(['patients', 'episodes', 'appointments', 'intakes', 'messages'])
        ->mapWithKeys(fn (string $table) => [$table => DB::table($table)->get()->keyBy('id')->map(fn (object $row) => (array) $row)->all()])
        ->all();
}

/** The backup is back, with the list of erasures of just now. Gives what the command says. */
function restore(array $backup): string
{
    foreach (array_reverse(array_keys($backup)) as $table) {
        DB::table($table)->delete();
    }
    foreach ($backup as $table => $rows) {
        DB::table($table)->insert(array_values($rows));
    }

    Artisan::call('erasures:apply');

    return Artisan::output();
}

/**
 * Makes a backup, does the rest as staff do it, and restores. What is left has to be what was in the backup and was still
 * there just before the restore: nothing that was erased, and all of the others.
 *
 * @param  list<string>  $since
 */
function restoreAfter(Appointment $visit, array $since): string
{
    $backup = people();

    foreach ($since as $step) {
        [$do, $who] = explode(' ', $step, 2);
        $patient = test()->patients[$who] ?? null;

        if (in_array($do, ['remove', 'empty'], true)) {
            $patient->episodes->each(fn (Episode $episode) => test()->delete(route('practice.episodes.destroy', $episode))->assertRedirect());
        }
        if ($do === 'empty') {
            continue;
        }

        $response = match ($do) {
            'link' => test()->put(route('practice.appointments.patient.update', $visit), ['patient' => $patient->id]),
            'add' => test()->post(route('practice.patients.store'), ['name' => $who, 'date_of_birth' => '1980-02-01', 'locale' => 'en', 'appointment' => $visit->id]),
            'rename' => test()->put(route('practice.patients.update', $patient), ['name' => 'other', 'date_of_birth' => '1980-02-01', 'locale' => 'en']),
            'remove' => test()->delete(route('practice.patients.destroy', $patient)),
            'erase' => test()->post(route('practice.patients.erasure.store', $patient ??= $visit->fresh()->patient), ['name' => $patient->fresh()->name]),
        };
        $response->assertRedirect()->assertSessionHasNoErrors();
    }

    $before = people();
    $said = restore($backup);

    foreach (people() as $table => $rows) {
        expect(array_keys($rows))->toEqualCanonicalizing(array_keys(array_intersect_key($backup[$table], $before[$table])));
    }

    return $said;
}

test('who was erased is gone again after a restore, whoever their visit was with in the backup', function (?string $with, array $since, int $erased) {
    $visit = ($this->visit)($this->patients[$with] ?? null);

    expect(restoreAfter($visit, $since))->toBe("Erasures in the list: {$erased}. Removed again: {$erased}.\n");
})->with([
    'with themselves' => ['ana', ['erase ana'], 1],
    'with nobody yet' => [null, ['link ana', 'erase ana'], 1],
    'with nobody yet, and they became a patient since' => [null, ['add new', 'erase new'], 1],
    'with the partner who booked it' => ['ben', ['link ana', 'erase ana'], 1],
    'with someone who was erased too, before them' => ['ben', ['link ana', 'erase ben', 'erase ana'], 2],
    'with someone who was erased too, after them' => ['ben', ['link ana', 'erase ana', 'erase ben'], 2],
    'with their second record, that was removed' => ['ana again', ['link ana', 'remove ana again', 'erase ana'], 3],
    'with themselves under another name' => ['ana', ['rename ana', 'erase ana'], 1],
    'with someone else, and they never came' => ['ben', ['remove zoe'], 2],
    'with someone who stays, in an episode that was removed there' => ['ben again', ['link ana', 'empty ben again', 'erase ana'], 2],
]);

test('a visit that went to its right patient since the backup stays, and the command says to link it again', function (string $with, array $since, int $erased) {
    $visit = ($this->visit)($this->patients[$with]);

    expect(restoreAfter($visit, $since))->toContain("Removed again: {$erased}.", 'Sunday 3 January, 9:00 AM: '.route('practice.appointments.patient.edit', $visit))
        ->and($visit->fresh())->patient_id->toBeNull()->episode_id->toBeNull();

    // Once: there is nothing left to do the second time.
    $this->artisan('erasures:apply')->expectsOutput("Erasures in the list: {$erased}. Removed again: 0.")->doesntExpectOutputToContain('link');
})->with([
    'from someone who was erased' => ['ana', ['link ben', 'erase ana'], 1],
    'from someone who was removed as an empty patient' => ['zoe', ['link ben', 'remove zoe'], 2],
    'from their own second record' => ['ben again', ['link ben', 'remove ben again'], 2],
    'from an episode that was removed' => ['ben again', ['link ben', 'empty ben again'], 1],
]);

test('a visit that is not on the list is never erased: the database refuses it', function () {
    $erasure = Erasure::create(['patient_id' => $this->patients['ana']->id, 'appointment_ids' => [], 'user_id' => auth()->id()]);
    $before = people();

    expect(fn () => app(ApplyErasure::class)->handle($erasure))->toThrow(QueryException::class)->and(people())->toEqual($before);
});

test('when it stops halfway nothing has changed, and the next time says the same', function () {
    $visit = ($this->visit)($this->patients['ana']);
    $backup = people();
    $this->put(route('practice.appointments.patient.update', $visit), ['patient' => $this->patients['ben']->id])->assertRedirect();
    $this->post(route('practice.patients.erasure.store', $this->patients['ana']), ['name' => 'ana'])->assertRedirect();

    $stop = true;
    Patient::deleting(function () use (&$stop) {
        throw_if($stop, 'The connection is gone.');
    });
    expect(fn () => restore($backup))->toThrow('The connection is gone.')->and(people())->toEqual($backup);

    $stop = false;
    $this->artisan('erasures:apply')->expectsOutputToContain(route('practice.appointments.patient.edit', $visit));
});

test('a message that was removed is back, and the command says which can be of someone who was erased', function () {
    $this->patients['ana']->update(['email' => 'ana@example.com', 'phone' => '+2975601234']);
    foreach (['Ana@example.com' => '08', '+2975601234' => '09', 'ben@example.com' => '10'] as $replyTo => $day) {
        Message::factory()->create(['reply_to' => $replyTo, 'created_at' => "2027-01-{$day} 13:00"]);
    }
    $backup = people();
    Message::all()->each(fn (Message $message) => $this->delete(route('practice.messages.destroy', $message))->assertRedirect());
    $this->post(route('practice.patients.erasure.store', $this->patients['ana']), ['name' => 'ana'])->assertRedirect();

    // Their moments, as the page has them, and nothing about a person.
    expect(restore($backup))->toContain('Friday 8 January, 9:00 AM', 'Saturday 9 January, 9:00 AM')
        ->not->toContain('Sunday 10 January')->not->toContain('example.com')->not->toContain('5601234');
});
